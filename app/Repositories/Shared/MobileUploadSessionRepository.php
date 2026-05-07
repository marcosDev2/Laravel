<?php

namespace App\Repositories\Shared;

use App\Models\Shared\MobileUploadSession;
use App\Models\Shared\MobileUploadFile;
use Illuminate\Support\Carbon;

class MobileUploadSessionRepository
{
    public function create(array $data): MobileUploadSession
    {
        return MobileUploadSession::query()->create($data);
    }

    public function existsBySessionId(string $sessionId): bool
    {
        return MobileUploadSession::query()
            ->where('session_id', $sessionId)
            ->exists();
    }

    public function findBySessionId(string $sessionId): ?MobileUploadSession
    {
        return MobileUploadSession::query()
            ->where('session_id', $sessionId)
            ->first();
    }

    public function findBySessionIdWithFiles(string $sessionId): ?MobileUploadSession
    {
        return MobileUploadSession::query()
            ->with([
                'files' => static fn ($query) => $query
                    ->orderBy('created_at')
                    ->orderBy('id'),
            ])
            ->where('session_id', $sessionId)
            ->first();
    }

    public function markExpired(MobileUploadSession $session): MobileUploadSession
    {
        $session->forceFill([
            'status' => MobileUploadSession::STATUS_EXPIRED,
        ])->save();

        return $session->refresh();
    }

    public function markCompleted(MobileUploadSession $session): MobileUploadSession
    {
        $session->forceFill([
            'status' => MobileUploadSession::STATUS_COMPLETED,
        ])->save();

        return $session->refresh();
    }

    public function createFile(MobileUploadSession $session, array $data): MobileUploadFile
    {
        return $session->files()->create($data);
    }

    public function expireOverduePendingSessions(Carbon $referenceTime): int
    {
        return MobileUploadSession::query()
            ->where('status', MobileUploadSession::STATUS_PENDING)
            ->where('expires_at', '<', $referenceTime)
            ->update([
                'status' => MobileUploadSession::STATUS_EXPIRED,
                'updated_at' => $referenceTime,
            ]);
    }
}
