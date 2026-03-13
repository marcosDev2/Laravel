<?php

namespace App\Actions\Auth\User;

use App\Models\Autorizacao\PessoaJuridicaNegada;
use App\Repositories\Auth\UserRepository;
use App\Models\User;

class SyncPessoasJuridicasNegadasAction
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    /**
     * Sincroniza as pessoas jurídicas negadas de um usuário.
     *
     * @param string $id UUID do usuário
     * @param array  $pessoaUuids Array de UUIDs de pessoas jurídicas
     */
    public function execute(string $id, array $pessoaUuids): User
    {
        $user = $this->repository->findByIdOrFail($id);
        $pessoaUuids = array_values(array_unique($pessoaUuids));

        // Remove pessoas que não estão mais na lista
        $user->pessoasJuridicasNegadas()
            ->whereNotIn('pessoa_uuid', $pessoaUuids)
            ->delete();

        // Adiciona novas (ignora duplicadas)
        foreach ($pessoaUuids as $pessoaUuid) {
            PessoaJuridicaNegada::firstOrCreate([
                'usuario_uuid' => $user->uuid,
                'pessoa_uuid' => $pessoaUuid,
            ]);
        }

        return $user->fresh();
    }
}
