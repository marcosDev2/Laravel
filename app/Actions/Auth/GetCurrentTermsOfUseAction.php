<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\Auth\TermsOfUseService;

class GetCurrentTermsOfUseAction
{
    public function __construct(
        private readonly TermsOfUseService $termsOfUseService,
    ) {
    }

    public function execute(User $user): array
    {
        return $this->termsOfUseService->currentTermPayloadForUser($user);
    }
}
