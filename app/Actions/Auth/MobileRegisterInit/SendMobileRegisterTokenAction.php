<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Repositories\Auth\MobileRegisterRepository;
use App\Services\MobileRegisterInit\MobileRegisterNotificationService;
use Illuminate\Validation\ValidationException;

class SendMobileRegisterTokenAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
        private readonly MobileRegisterNotificationService $notificationService,
    ) {
    }

    public function execute(array $data, string $tipoPessoa): array
    {
        $latest = $this->repository->latestTokenForDocument($data['cpf'], $tipoPessoa);
        $lockSeconds = (int) config('mobile_register.resend_lock_seconds', 60);

        if ($latest && $latest->created_at?->gt(now()->subSeconds($lockSeconds))) {
            throw ValidationException::withMessages([
                'cpf' => ['Aguarde antes de solicitar um novo token.'],
            ]);
        }

        $token = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $tokenRecord = $this->repository->createToken([
            'tipo_pessoa' => $tipoPessoa,
            'documento' => $data['cpf'],
            'email' => $data['email'],
            'celular' => $data['celular'],
            'token' => $token,
        ]);

        $notifications = $this->notificationService->sendRegisterToken(
            $data['celular'],
            $data['email'],
            $token
        );

        $payload = [
            'success' => true,
            'tipo_pessoa' => $tipoPessoa,
            'documento' => $tokenRecord->documento,
            'enviado' => $notifications,
        ];

        if ((bool) config('mobile_register.return_token_in_response', false)) {
            $payload['token'] = $token;
        }

        return $payload;
    }
}
