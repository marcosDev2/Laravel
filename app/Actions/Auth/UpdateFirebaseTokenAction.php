<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Repositories\Auth\FirebaseNotificationRepository;

class UpdateFirebaseTokenAction
{
    public function __construct(
        private readonly FirebaseNotificationRepository $repository,
    ) {
    }

    public function execute(User $user, string $fcmToken): array
    {
        $user = $this->repository->updateUserFcmToken($user, $fcmToken);

        return [
            'success' => true,
            'user_uuid' => $user->uuid,
            'fcm_token' => $user->fcm_token,
        ];
    }
}
