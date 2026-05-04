<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Repositories\Auth\FirebaseNotificationRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ShowFirebaseNotificationAction
{
    public function __construct(
        private readonly FirebaseNotificationRepository $repository,
    ) {
    }

    public function execute(User $user, string $uuid): array
    {
        $notification = $this->repository->findForUser($user, $uuid);

        if ($notification === null) {
            throw new NotFoundHttpException('Notificação não encontrada.');
        }

        $notification = $this->repository->markAsRead($notification);

        return [
            'uuid' => $notification->uuid,
            'titulo' => $notification->titulo,
            'mensagem' => $notification->mensagem,
            'data' => $notification->data ?? [],
            'status_leitura' => (bool) $notification->status_leitura,
            'read_at' => $notification->read_at?->toISOString(),
            'created_at' => $notification->created_at?->toISOString(),
        ];
    }
}
