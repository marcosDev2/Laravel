<?php

namespace App\Services\MobileRegisterInit;

use Illuminate\Http\Client\RequestException;
use App\Services\Push\FirebaseNotificationService;
use App\Services\WhatsApp\MetaWebhookService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MobileRegisterNotificationService
{
    public function __construct(
        private readonly MetaWebhookService $metaWebhookService,
        private readonly FirebaseNotificationService $firebaseNotificationService,
    ) {
    }

    public function sendRegisterToken(string $celular, string $email, string $token): array
    {
        $result = [
            'whatsapp' => false,
            'email' => false,
        ];

        $phone = preg_replace('/\D/', '', $celular);

        if ($phone !== '') {
            try {
                $this->metaWebhookService->sendRegisterTokenMotorista('55'.$phone, $token);
                $result['whatsapp'] = true;
            } catch (Throwable $exception) {
                Log::warning('Falha ao enviar token de cadastro por WhatsApp.', [
                    'phone' => $phone,
                    'error' => $exception->getMessage(),
                    ...$this->whatsappErrorContext($exception),
                ]);
            }
        }

        if ($email !== '') {
            try {
                Mail::raw("Seu token de cadastro e: {$token}", function ($message) use ($email): void {
                    $message->to($email)->subject('Token de cadastro');
                });
                $result['email'] = true;
            } catch (Throwable $exception) {
                Log::warning('Falha ao enviar token de cadastro por e-mail.', [
                    'email' => $email,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $result;
    }

    public function sendApprovalStatus(
        \App\Models\User $user,
        string $status,
        string $celular,
        string $email,
        ?string $pushToken = null,
    ): array
    {
        $result = [
            'whatsapp' => false,
            'email' => false,
            'push' => false,
        ];

        $phone = preg_replace('/\D/', '', $celular);

        if ($phone !== '') {
            try {
                if ($status === 'A') {
                    $this->metaWebhookService->sendMessageApproveUserMotorista('55'.$phone);
                }

                if ($status === 'R') {
                    $this->metaWebhookService->sendMessageReproveUserMotorista('55'.$phone);
                }

                if (in_array($status, ['A', 'R'], true)) {
                    $result['whatsapp'] = true;
                }
            } catch (Throwable $exception) {
                Log::warning('Falha ao enviar notificacao de analise por WhatsApp.', [
                    'phone' => $phone,
                    'status' => $status,
                    'error' => $exception->getMessage(),
                    ...$this->whatsappErrorContext($exception),
                ]);
            }
        }

        if ($email !== '' && in_array($status, ['A', 'R'], true)) {
            try {
                $subject = $status === 'A' ? 'Cadastro aprovado' : 'Cadastro reprovado';
                $content = $status === 'A'
                    ? 'Seu cadastro foi aprovado.'
                    : 'Seu cadastro foi reprovado. Revise os dados e documentos enviados.';

                Mail::raw($content, function ($message) use ($email, $subject): void {
                    $message->to($email)->subject($subject);
                });
                $result['email'] = true;
            } catch (Throwable $exception) {
                Log::warning('Falha ao enviar notificacao de analise por e-mail.', [
                    'email' => $email,
                    'status' => $status,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if (in_array($status, ['A', 'R'], true)) {
            try {
                $pushResult = $this->firebaseNotificationService->notifyUser(
                    $user,
                    [
                        'title' => $status === 'A' ? 'Usuario Aprovado' : 'Usuario Reprovado',
                        'body' => $status === 'A'
                            ? 'Seu cadastro foi APROVADO, novas permissoes foram disponibilizadas, acesse o aplicativo e confira!'
                            : 'Seu cadastro foi REPROVADO, confirme suas informacoes para uma nova analise.',
                    ],
                    [],
                    $pushToken,
                );

                $result['push'] = $pushResult['push'];
                $result['inbox'] = $pushResult['inbox'];
                $result['push_status'] = $pushResult['status'];
                $result['notification_uuid'] = $pushResult['notification_uuid'];

                if (array_key_exists('push_error', $pushResult)) {
                    $result['push_error'] = $pushResult['push_error'];
                }
            } catch (Throwable $exception) {
                Log::warning('Falha ao enviar notificacao de analise por push.', [
                    'status' => $status,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $result;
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
