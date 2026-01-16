<?php

namespace App\Actions\Pessoa\Regiao;

use App\Models\Pessoa\Regiao;
use App\Repositories\Pessoa\Regiao\RegiaoRepository;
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
