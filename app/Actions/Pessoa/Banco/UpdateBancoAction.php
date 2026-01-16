<?php

namespace App\Actions\Pessoa\Banco;

use App\Repositories\Pessoa\Banco\BancoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateBancoAction
{
    public function __construct(
        private BancoRepository $repo
    ) {}

    public function execute(string $uuid, array $data): array
    {
        $banco = $this->repo->findByUuidOrFail($uuid);

        if (isset($data['codigo']) && $this->repo->existsByCodigo($data['codigo'], $banco->id)) {
            throw new DomainException('Já existe um banco com este código.');
        }

        return DB::transaction(function () use ($banco, $data) {
            $banco = $this->repo->update($banco, $data);

            return [
                'uuid' => $banco->uuid,
                'codigo' => $banco->codigo,
                'nome' => $banco->nome,
                'ativo' => $banco->ativo,
            ];
        });
    }
}
