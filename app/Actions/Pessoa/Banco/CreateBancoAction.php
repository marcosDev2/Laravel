<?php

namespace App\Actions\Pessoa\Banco;

use App\Models\Pessoa\Banco;
use App\Repositories\Pessoa\Banco\BancoRepository;
use DomainException;
use Illuminate\Support\Str;

class CreateBancoAction
{
    public function __construct(
        private BancoRepository $repo
    ) {}

    public function execute(array $data): Banco
    {
        if ($this->repo->existsByCodigo($data['codigo'])) {
            throw new DomainException('Já existe um banco com este código.');
        }

        return Banco::create([
            'uuid' => (string) Str::uuid(),
            'codigo' => $data['codigo'],
            'nome' => $data['nome'],
            'ativo' => $data['ativo'] ?? true,
        ]);
    }
}
