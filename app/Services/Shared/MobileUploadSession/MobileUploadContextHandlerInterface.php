<?php

namespace App\Services\Shared\MobileUploadSession;

use App\Models\Shared\MobileUploadSession;

interface MobileUploadContextHandlerInterface
{
    public function origin(): string;

    /**
     * @return array<string, mixed>
     */
    public function handle(MobileUploadSession $session, int $filesCount): array;
}
