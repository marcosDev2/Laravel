<?php

namespace App\Actions\Crm\Regiao;

use App\Models\Crm\Regiao;
use App\Repositories\Crm\Regiao\RegiaoRepository;
use DomainException;
use Illuminate\Support\Str;

class CreateRegiaoAction
{
    public function __construct(
        private RegiaoRepository $repo
    ) {}

    public function execute(array $data): Regiao
    {
        if ($this->repo->existsByNome($data['nome'])) {
            throw new DomainException('Já existe uma região com este nome.');
        }

        return Regiao::create([
            'uuid' => (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => $data['ativo'] ?? true,
        ]);
    }
}
