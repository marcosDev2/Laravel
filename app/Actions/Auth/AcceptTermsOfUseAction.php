<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\Auth\TermsOfUseService;

class AcceptTermsOfUseAction
{
    public function __construct(
        private readonly TermsOfUseService $termsOfUseService,
    ) {
    }

    public function execute(User $user, array $payload): array
    {
        return $this->termsOfUseService->acceptCurrentTerm(
            $user,
            $payload['termo_uuid'],
            'app',
        );
    }
}
