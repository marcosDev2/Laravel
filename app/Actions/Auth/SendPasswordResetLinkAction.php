<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\WhatsApp\MetaWebhookService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Throwable;

class SendPasswordResetLinkAction
{
    public function __construct(
        private readonly MetaWebhookService $metaWebhookService,
    ) {
    }

    /**
     * @param  array{cpf: string, via_app?: bool}  $data
     */
    public function execute(array $data): void
    {
        $cpf = preg_replace('/\D/', '', $data['cpf']) ?? $data['cpf'];
        $viaApp = (bool) ($data['via_app'] ?? false);

        $user = User::query()
            ->with('pessoa.telefones')
            ->where('cpf', $cpf)
            ->where('ativo', true)
            ->first();

        if (!$user) {
            return;
        }

        $email = trim((string) $user->email);
        $phone = $viaApp ? $this->resolveNotificationPhone($user) : '';

        if ($email === '' && $phone === '') {
            return;
        }

        $token = Password::broker('users')->createToken($user);

        if ($email !== '') {
            $user->notify(new ResetPassword($token));
        }

        if ($phone === '') {
            return;
        }

        try {
            $this->metaWebhookService->sendMessageRecoverPassword('55'.$phone, $this->buildResetUrl($token));
        } catch (Throwable $exception) {
            Log::warning('Falha ao enviar link de redefinicao de senha por WhatsApp.', [
                'user_uuid' => $user->uuid,
                'phone' => $phone,
                'error' => $exception->getMessage(),
                ...$this->whatsappErrorContext($exception),
            ]);
        }
    }

    private function buildResetUrl(string $token): string
    {
        $frontendUrl = (string) (
            config('auth.password_reset.frontend_url')
            ?: rtrim((string) config('app.url'), '/').'/redefinir-senha'
        );

        $separator = str_contains($frontendUrl, '?') ? '&' : '?';

        return $frontendUrl.$separator.http_build_query([
            'token' => $token,
        ]);
    }

    private function resolveNotificationPhone(User $user): string
    {
        $telefones = $user->pessoa?->telefones;

        if ($telefones === null) {
            return '';
        }

        $telefone = $telefones->firstWhere('principal', true)
            ?? $telefones->firstWhere('ativo', true)
            ?? $telefones->first();

        return preg_replace('/\D/', '', (string) ($telefone?->telefone ?? ''));
    }

    /**
     * @return array<string, mixed>
     */
    private function whatsappErrorContext(Throwable $exception): array
    {
        if (! $exception instanceof RequestException || $exception->response === null) {
            return [];
        }

        return [
            'provider_status' => $exception->response->status(),
            'provider_body' => $exception->response->body(),
        ];
    }
}
