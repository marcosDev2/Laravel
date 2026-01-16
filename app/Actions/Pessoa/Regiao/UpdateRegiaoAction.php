<?php

namespace App\Actions\Pessoa\Regiao;

use App\Repositories\Pessoa\Regiao\RegiaoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateRegiaoAction
{
    public function __construct(
        private RegiaoRepository $repo
    ) {}

    public function execute(string $uuid, array $data): array
    {
        $regiao = $this->repo->findByUuidOrFail($uuid);

        if (isset($data['nome']) && $this->repo->existsByNome($data['nome'], $regiao->id)) {
            throw new DomainException('Já existe uma região com este nome.');
        }

        return DB::transaction(function () use ($regiao, $data) {
            $regiao = $this->repo->update($regiao, $data);

            return [
                'uuid' => $regiao->uuid,
                'nome' => $regiao->nome,
                'ativo' => $regiao->ativo,
            ];
        });
    }
}
