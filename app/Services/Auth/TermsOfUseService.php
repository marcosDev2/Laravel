<?php

namespace App\Services\Auth;

use App\Models\Auth\TermsOfUse;
use App\Models\User;
use App\Repositories\Auth\TermsOfUseRepository;
use Illuminate\Validation\ValidationException;

class TermsOfUseService
{
    public function __construct(
        private readonly TermsOfUseRepository $repository,
    ) {
    }

    public function summaryForUser(User $user): array
    {
        $term = $this->repository->currentValidTerm();

        if (! $term) {
            return [
                'aceitou_ultimo_termo' => true,
                'pendente_aceite' => false,
                'ultimo_termo' => null,
            ];
        }

        $accepted = $this->repository->userAcceptedTerm($user->uuid, $term->uuid);

        return [
            'aceitou_ultimo_termo' => $accepted,
            'pendente_aceite' => ! $accepted,
            'ultimo_termo' => $this->termPayload($term),
        ];
    }

    public function currentTermPayloadForUser(User $user): array
    {
        $term = $this->repository->currentValidTerm();

        if (! $term) {
            throw ValidationException::withMessages([
                'termo_uuid' => ['Nenhum termo de uso vigente foi encontrado.'],
            ]);
        }

        return [
            'aceitou_ultimo_termo' => $this->repository->userAcceptedTerm($user->uuid, $term->uuid),
            'termo' => [
                ...$this->termPayload($term),
                'conteudo' => $term->conteudo,
            ],
        ];
    }

    public function acceptCurrentTerm(User $user, string $termUuid, string $origem = 'app'): array
    {
        $term = $this->repository->currentValidTerm();

        if (! $term) {
            throw ValidationException::withMessages([
                'termo_uuid' => ['Nenhum termo de uso vigente foi encontrado.'],
            ]);
        }

        if ((string) $term->uuid !== (string) $termUuid) {
            throw ValidationException::withMessages([
                'termo_uuid' => ['O termo informado não corresponde ao último termo vigente.'],
            ]);
        }

        $this->repository->acceptTerm($user->uuid, $term->uuid, $origem);

        return [
            'message' => 'Termos aceitos com sucesso.',
            'termos_uso' => $this->summaryForUser($user),
        ];
    }

    public function acceptLatestValidTerm(User $user, string $origem = 'cadastro'): void
    {
        $term = $this->repository->currentValidTerm();

        if (! $term) {
            return;
        }

        $this->repository->acceptTerm($user->uuid, $term->uuid, $origem);
    }

    private function termPayload(TermsOfUse $term): array
    {
        return [
            'uuid' => $term->uuid,
            'titulo' => $term->titulo,
            'versao' => $term->versao,
            'vigente_em' => optional($term->vigente_em)?->toISOString(),
        ];
    }
}
