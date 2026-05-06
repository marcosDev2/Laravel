<?php

namespace App\Actions\Shared\MobileUploadSession;

use App\Repositories\Shared\MobileUploadSessionRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class ExpireMobileUploadSessionsAction
{
    public function __construct(
        private readonly MobileUploadSessionRepository $repository,
    ) {
    }

    public function execute(?Carbon $referenceTime = null): int
    {
        $referenceTime ??= now();

        $expiredCount = $this->repository->expireOverduePendingSessions($referenceTime);

        Log::info('mobile_upload.sessions.expired', [
            'expired_count' => $expiredCount,
            'reference_time' => $referenceTime->toIso8601String(),
        ]);

        return $expiredCount;
    }
}
