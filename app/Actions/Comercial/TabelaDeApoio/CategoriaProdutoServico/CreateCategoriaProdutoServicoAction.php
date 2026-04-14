<?php

namespace App\Actions\Comercial\TabelaDeApoio\CategoriaProdutoServico;

use App\Repositories\Comercial\CategoriaProdutoServicoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCategoriaProdutoServicoAction
{
    public function __construct(private readonly CategoriaProdutoServicoRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        if ($this->repository->existsByNome($data['nome'])) {
            throw new DomainException('Ja existe uma categoria de produto/servico com este nome.');
        }

        $payload = [
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
        ];

        $categoriaProdutoServico = DB::transaction(fn () => $this->repository->create($payload));

        return ['data' => $categoriaProdutoServico];
    }
}
