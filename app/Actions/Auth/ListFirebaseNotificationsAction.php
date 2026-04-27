<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Repositories\Auth\FirebaseNotificationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListFirebaseNotificationsAction
{
    public function __construct(
        private readonly FirebaseNotificationRepository $repository,
    ) {
    }

    public function execute(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginateForUser($user, $perPage)
            ->through(fn ($notification) => [
                'uuid' => $notification->uuid,
                'titulo' => $notification->titulo,
                'mensagem' => $notification->mensagem,
                'data' => $notification->data ?? [],
                'status_leitura' => (bool) $notification->status_leitura,
                'read_at' => $notification->read_at?->toISOString(),
                'created_at' => $notification->created_at?->toISOString(),
            ]);
    }
}
