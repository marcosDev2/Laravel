<?php

namespace App\Services\Shared;

use App\Models\Shared\MobileUploadSession;
use Carbon\CarbonInterface;

class MobileUploadSessionResponseBuilder
{
    public function build(MobileUploadSession $session, ?CarbonInterface $expiresAt = null): array
    {
        return [
            'sessionId' => $session->session_id,
            'uploadUrl' => $this->uploadUrl($session->session_id),
            'status' => $session->status,
            'accept' => $session->accept,
            'multiple' => $session->multiple,
            'maxFileSizeMb' => $session->max_file_size_mb,
            'expiresAt' => $this->formatIsoMilliseconds($expiresAt ?? $session->expires_at),
        ];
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
