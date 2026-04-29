<?php

namespace App\Repositories\Shared;

use App\Models\Shared\MobileUploadSession;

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
}
