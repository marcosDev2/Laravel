<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\Auth\MobileRegisterProfile;
use App\Repositories\Auth\MobileRegisterRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListMobileRegisterUsersAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
    ) {
    }

    public function execute(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginateProfiles($perPage, $filters)
            ->through(fn (MobileRegisterProfile $profile) => [
                'uuid' => $profile->uuid,
                'user_uuid' => $profile->user_uuid,
                'pessoa_uuid' => $profile->pessoa_uuid,
                'tipo_pessoa' => $profile->tipo_pessoa,
                'status' => $profile->status,
                'nome' => $profile->user?->nome,
                'email' => $profile->user?->email,
                'documento' => $profile->user?->cpf,
                'celular' => $profile->pessoa?->telefones->firstWhere('principal', true)?->telefone,
                'motivo_reprovacao' => $profile->motivo_reprovacao,
                'observacao_analise' => $profile->observacao_analise,
                'updated_at' => $profile->updated_at?->toISOString(),
            ]);
    }
}
