<?php

namespace App\Actions\Shared\MobileUploadSession;

use App\Models\Shared\MobileUploadSession;
use App\Models\User;
use App\Repositories\Shared\MobileUploadSessionRepository;
use App\Services\Shared\MobileUploadSessionResponseBuilder;
use Illuminate\Support\Str;

class CreateMobileUploadSessionAction
{
    public function __construct(
        private readonly MobileUploadSessionRepository $repository,
        private readonly MobileUploadSessionResponseBuilder $responseBuilder,
    ) {
    }

    public function execute(array $data, User $user): array
    {
        $sessionId = $this->generateSessionId();
        $expiresAt = now()->addMinutes((int) $data['expiresInMinutes']);

        $session = $this->repository->create([
            'session_id' => $sessionId,
            'user_uuid' => $user->uuid,
            'status' => MobileUploadSession::STATUS_PENDING,
            'accept' => $data['accept'],
            'multiple' => (bool) $data['multiple'],
            'max_file_size_mb' => (int) $data['maxFileSizeMb'],
            'expires_at' => $expiresAt,
            'context' => $data['context'] ?? null,
        ]);

        return $this->responseBuilder->build($session, $expiresAt);
    }

    private function generateSessionId(): string
    {
        do {
            $sessionId = Str::random(32);
        } while ($this->repository->existsBySessionId($sessionId));

        return $sessionId;
    }

}
