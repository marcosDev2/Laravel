<?php

namespace App\Repositories\Auth;

use App\Models\Auth\FirebaseNotification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FirebaseNotificationRepository
{
    public function create(array $payload): FirebaseNotification
    {
        return FirebaseNotification::create($payload);
    }

    public function updateUserFcmToken(User $user, string $fcmToken): User
    {
        $user->fill([
            'fcm_token' => $fcmToken,
        ])->save();

        return $user->refresh();
    }

    public function paginateForUser(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return FirebaseNotification::query()
            ->where('user_uuid', $user->uuid)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function findForUserOrFail(User $user, string $uuid): FirebaseNotification
    {
        return FirebaseNotification::query()
            ->where('user_uuid', $user->uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findForUser(User $user, string $uuid): ?FirebaseNotification
    {
        return FirebaseNotification::query()
            ->where('user_uuid', $user->uuid)
            ->where('uuid', $uuid)
            ->first();
    }

    public function markAsRead(FirebaseNotification $notification): FirebaseNotification
    {
        $notification->fill([
            'status_leitura' => true,
            'read_at' => $notification->read_at ?? now(),
        ])->save();

        return $notification->refresh();
    }

    public function markAllAsRead(User $user): int
    {
        return FirebaseNotification::query()
            ->where('user_uuid', $user->uuid)
            ->where('status_leitura', false)
            ->update([
                'status_leitura' => true,
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }
}
