<?php

namespace App\Repositories\Auth;

use App\Models\Auth\TermsOfUse;
use App\Models\Auth\TermsOfUseAcceptance;

class TermsOfUseRepository
{
    public function currentValidTerm(): ?TermsOfUse
    {
        return TermsOfUse::query()
            ->where('ativo', true)
            ->where(function ($query) {
                $query->whereNull('vigente_em')
                    ->orWhere('vigente_em', '<=', now());
            })
            ->orderByDesc('vigente_em')
            ->orderByDesc('created_at')
            ->first();
    }

    public function userAcceptedTerm(string $userUuid, string $termUuid): bool
    {
        return TermsOfUseAcceptance::query()
            ->where('user_uuid', $userUuid)
            ->where('term_uuid', $termUuid)
            ->exists();
    }

    public function acceptTerm(string $userUuid, string $termUuid, string $origem = 'app'): TermsOfUseAcceptance
    {
        return TermsOfUseAcceptance::query()->firstOrCreate(
            [
                'user_uuid' => $userUuid,
                'term_uuid' => $termUuid,
            ],
            [
                'aceito_em' => now(),
                'origem' => $origem,
            ],
        );
    }
}
