<?php

namespace App\Services\Push;

use App\Models\User;
use App\Repositories\Auth\FirebaseNotificationRepository;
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
     * @return array{push:bool,inbox:bool,status:int,notification_uuid:?string}
     */
    public function notifyUser(User $user, array $notification, array $data = []): array
    {
        $record = $this->repository->create([
            'user_uuid' => $user->uuid,
            'titulo' => $notification['title'],
            'mensagem' => $notification['body'],
            'data' => $data,
            'status_leitura' => false,
        ]);

        $fcmToken = trim((string) ($user->fcm_token ?? ''));

        if ($fcmToken === '') {
            return [
                'push' => false,
                'inbox' => true,
                'status' => 985,
                'notification_uuid' => $record->uuid,
            ];
        }

        try {
            $this->pushService->sendToDevice(
                $fcmToken,
                $notification['title'],
                $notification['body'],
                $data,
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
            ];
        }
    }
}
