<?php

namespace App\Services\Push;

use App\Models\User;
use App\Repositories\Auth\FirebaseNotificationRepository;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Throwable;

class FirebaseNotificationService
{
    public function __construct(
        private readonly FirebaseNotificationRepository $repository,
        private readonly FirebasePushService $pushService,
    ) {
    }

    /**
     * @param  array{title:string,body:string}  $notification
     * @param  array<string, mixed>  $data
     * @return array{push:bool,inbox:bool,status:int,notification_uuid:?string,push_error?:array<string,mixed>}
     */
    public function notifyUser(User $user, array $notification, array $data = [], ?string $overrideFcmToken = null): array
    {
        $record = $this->repository->create([
            'user_uuid' => $user->uuid,
            'titulo' => $notification['title'],
            'mensagem' => $notification['body'],
            'data' => $data,
            'status_leitura' => false,
        ]);

        $payloadData = array_merge($data, [
            'notification_uuid' => $record->uuid,
            'message_uuid' => $record->uuid,
            'route' => data_get($data, 'route', '/notificacaoFirebase/mensagem/'.$record->uuid),
        ]);

        if ($payloadData !== ($record->data ?? [])) {
            $record->fill([
                'data' => $payloadData,
            ])->save();
            $record = $record->refresh();
        }

        $fcmToken = trim((string) ($overrideFcmToken ?: $user->fcm_token ?? ''));

        if ($fcmToken === '') {
            return [
                'push' => false,
                'inbox' => true,
                'status' => 985,
                'notification_uuid' => $record->uuid,
                'push_error' => [
                    'reason' => 'missing_device_token',
                    'message' => 'Token do dispositivo não informado.',
                ],
            ];
        }

        try {
            $this->pushService->sendToDevice(
                $fcmToken,
                $notification['title'],
                $notification['body'],
                $payloadData,
            );

            return [
                'push' => true,
                'inbox' => true,
                'status' => 200,
                'notification_uuid' => $record->uuid,
            ];
        } catch (Throwable $exception) {
            Log::warning('Falha ao enviar notificacao Firebase para o usuario.', [
                'user_uuid' => $user->uuid,
                'notification_uuid' => $record->uuid,
                'error' => $exception->getMessage(),
            ]);

            return [
                'push' => false,
                'inbox' => true,
                'status' => 500,
                'notification_uuid' => $record->uuid,
                'push_error' => $this->formatPushError($exception),
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPushError(Throwable $exception): array
    {
        $payload = [
            'reason' => 'provider_error',
            'message' => $exception->getMessage(),
        ];

        if (! $exception instanceof RequestException || $exception->response === null) {
            return $payload;
        }

        return array_merge($payload, [
            'provider_status' => $exception->response->status(),
            'provider_body' => $exception->response->body(),
        ]);
    }
}
