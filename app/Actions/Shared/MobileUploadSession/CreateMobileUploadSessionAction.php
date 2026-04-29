<?php

namespace App\Actions\Shared\MobileUploadSession;

use App\Models\Shared\MobileUploadSession;
use App\Models\User;
use App\Repositories\Shared\MobileUploadSessionRepository;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

class CreateMobileUploadSessionAction
{
    public function __construct(
        private readonly MobileUploadSessionRepository $repository,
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

        return [
            'sessionId' => $session->session_id,
            'uploadUrl' => $this->uploadUrl($session->session_id),
            'status' => $session->status,
            'accept' => $session->accept,
            'multiple' => $session->multiple,
            'maxFileSizeMb' => $session->max_file_size_mb,
            'expiresAt' => $this->formatIsoMilliseconds($expiresAt),
        ];
    }

    private function generateSessionId(): string
    {
        do {
            $sessionId = Str::random(32);
        } while ($this->repository->existsBySessionId($sessionId));

        return $sessionId;
    }

    private function uploadUrl(string $sessionId): string
    {
        $frontendUrl = trim((string) config('mobile_upload.frontend_url'));

        if ($frontendUrl === '') {
            $frontendUrl = (string) config('app.url', 'http://localhost');
        }

        return rtrim($frontendUrl, '/').'/mobile-upload/'.$sessionId;
    }

    private function formatIsoMilliseconds(CarbonInterface $date): string
    {
        return $date->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');
    }
}
