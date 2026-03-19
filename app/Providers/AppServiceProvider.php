<?php

namespace App\Providers;

use App\Models\Auth\PersonalAccessToken;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
        $this->registerValidationRules();
        $this->configurePasswordResetUrl();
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

            return in_array(strlen($digits), [11, 14], true);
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

        RateLimiter::for('auth-password-email', function (Request $request) {
            $email = mb_strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(3)
                ->by("password-email|{$request->ip()}|{$email}")
                ->response(function () {
                    return response()->json([
                        'message' => 'Muitas tentativas de envio de redefinição. Tente novamente em instantes.',
                    ], 429);
                });
        });

        RateLimiter::for('auth-password-reset', function (Request $request) {
            $email = mb_strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(5)
                ->by("password-reset|{$request->ip()}|{$email}")
                ->response(function () {
                    return response()->json([
                        'message' => 'Muitas tentativas de redefinição de senha. Tente novamente em instantes.',
                    ], 429);
                });
        });
    }

    private function configurePasswordResetUrl(): void
    {
        ResetPassword::createUrlUsing(function (mixed $notifiable, string $token): string {
            $frontendUrl = (string) (
                config('auth.password_reset.frontend_url')
                ?: rtrim((string) config('app.url'), '/').'/redefinir-senha'
            );

            $separator = str_contains($frontendUrl, '?') ? '&' : '?';

            return $frontendUrl.$separator.http_build_query([
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
        });
    }
}
