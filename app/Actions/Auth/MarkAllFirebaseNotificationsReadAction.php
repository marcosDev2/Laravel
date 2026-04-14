<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Repositories\Auth\FirebaseNotificationRepository;

class MarkAllFirebaseNotificationsReadAction
{
    public function __construct(
        private readonly FirebaseNotificationRepository $repository,
    ) {
    }

    public function execute(User $user): array
    {
        return [
            'success' => true,
            'updated' => $this->repository->markAllAsRead($user),
        ];
    }
}
