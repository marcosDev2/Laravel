<?php

namespace App\Providers;

use App\Services\Lancamento\Ciot\Contracts\AnttGatewayInterface;
use App\Services\Lancamento\Ciot\Contracts\CiotGatewayInterface;
use App\Services\Lancamento\Ciot\Contracts\LimiteFinanceiroGatewayInterface;
use App\Services\Lancamento\Ciot\AnttCiotGateway;
use App\Services\Lancamento\Ciot\AnttGateway;
use App\Services\Lancamento\Ciot\NullLimiteFinanceiroGateway;
use App\Services\Lancamento\IntegrationAuditContext;
use App\Models\Auth\PersonalAccessToken;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(IntegrationAuditContext::class);
        $this->app->singleton(AnttGatewayInterface::class, AnttGateway::class);
        $this->app->singleton(CiotGatewayInterface::class, AnttCiotGateway::class);
        $this->app->singleton(LimiteFinanceiroGatewayInterface::class, NullLimiteFinanceiroGateway::class);
    }

    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
        $this->registerValidationRules();
        $this->configurePasswordResetNotification();
        $this->registerAuthRateLimiters();
    }

    private function registerValidationRules(): void
    {
        Validator::extend('cpf_cnpj', static function (string $attribute, mixed $value): bool {
            if ($value === null || $value === '') {
                return true;
            }

            if (! is_scalar($value)) {
                return false;
            }

            $digits = preg_replace('/\D/', '', (string) $value);

            $isRepeated = static function (string $document): bool {
                return preg_match('/^(\d)\1+$/', $document) === 1;
            };

            $validateCpf = static function (string $cpf) use ($isRepeated): bool {
                if (strlen($cpf) !== 11 || $isRepeated($cpf)) {
                    return false;
                }

                for ($position = 9; $position < 11; $position++) {
                    $sum = 0;

                    for ($index = 0; $index < $position; $index++) {
                        $sum += ((int) $cpf[$index]) * (($position + 1) - $index);
                    }

                    $digit = ((10 * $sum) % 11) % 10;

                    if ((int) $cpf[$position] !== $digit) {
                        return false;
                    }
                }

                return true;
            };

            $validateCnpj = static function (string $cnpj) use ($isRepeated): bool {
                if (strlen($cnpj) !== 14 || $isRepeated($cnpj)) {
                    return false;
                }

                $firstWeights = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
                $secondWeights = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

                $calculateDigit = static function (string $document, array $weights): int {
                    $sum = 0;

                    foreach ($weights as $index => $weight) {
                        $sum += ((int) $document[$index]) * $weight;
                    }

                    $remainder = $sum % 11;

                    return $remainder < 2 ? 0 : 11 - $remainder;
                };

                $firstDigit = $calculateDigit($cnpj, $firstWeights);
                $secondDigit = $calculateDigit($cnpj, $secondWeights);

                return (int) $cnpj[12] === $firstDigit
                    && (int) $cnpj[13] === $secondDigit;
            };

            return match (strlen($digits)) {
                11 => $validateCpf($digits),
                14 => $validateCnpj($digits),
                default => false,
            };
        }, 'O campo :attribute não possui o formato válido de CPF ou CNPJ.');
    }

    private function registerAuthRateLimiters(): void
    {
        RateLimiter::for('auth-login', function (Request $request) {
            $cpf = preg_replace('/\D/', '', (string) $request->input('cpf', ''));

            return Limit::perMinute(5)
                ->by("login|{$request->ip()}|{$cpf}")
                ->response(function () {
                    return response()->json([
                        'message' => 'Muitas tentativas de login. Tente novamente em instantes.',
                    ], 429);
                });
        });

        RateLimiter::for('auth-refresh', function (Request $request) {
            return Limit::perMinute(10)
                ->by("refresh|{$request->ip()}")
                ->response(function () {
                    return response()->json([
                        'message' => 'Muitas tentativas de refresh. Tente novamente em instantes.',
                    ], 429);
                });
        });

        RateLimiter::for('auth-password-cpf', function (Request $request) {
            $cpf = preg_replace('/\D/', '', (string) $request->input('cpf', ''));

            return Limit::perMinute(3)
                ->by("password-cpf|{$request->ip()}|{$cpf}")
                ->response(function () {
                    return response()->json([
                        'message' => 'Muitas tentativas de envio de redefinição. Tente novamente em instantes.',
                    ], 429);
                });
        });

        RateLimiter::for('auth-password-reset', function (Request $request) {
            $identifier = mb_strtolower(trim((string) $request->input('email', '')));

            if ($identifier === '') {
                $identifier = hash('sha256', (string) $request->input('token', ''));
            }

            return Limit::perMinute(5)
                ->by("password-reset|{$request->ip()}|{$identifier}")
                ->response(function () {
                    return response()->json([
                        'message' => 'Muitas tentativas de redefinição de senha. Tente novamente em instantes.',
                    ], 429);
                });
        });
    }

    private function configurePasswordResetNotification(): void
    {
        $buildResetUrl = static function (mixed $notifiable, string $token): string {
            $frontendUrl = (string) (
                config('auth.password_reset.frontend_url')
                ?: rtrim((string) config('app.url'), '/').'/redefinir-senha'
            );

            $separator = str_contains($frontendUrl, '?') ? '&' : '?';

            return $frontendUrl.$separator.http_build_query([
                'token' => $token,
            ]);
        };

        ResetPassword::createUrlUsing($buildResetUrl);

        ResetPassword::toMailUsing(function (mixed $notifiable, string $token) use ($buildResetUrl): MailMessage {
            $resetUrl = $buildResetUrl($notifiable, $token);
            $expireInMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
            $appName = trim((string) config('mail.from.name', ''));

            if ($appName === '' || $appName === 'Example') {
                $appName = 'Aproms Net';
            }

            return (new MailMessage)
                ->subject('Redefinição de senha | '.$appName)
                ->view([
                    'html' => 'emails.auth.reset-password',
                    'text' => 'emails.auth.reset-password-text',
                ], [
                    'appName' => $appName,
                    'expireInMinutes' => $expireInMinutes,
                    'resetUrl' => $resetUrl,
                    'userName' => trim((string) ($notifiable->nome ?? '')),
                ]);
        });
    }
}
