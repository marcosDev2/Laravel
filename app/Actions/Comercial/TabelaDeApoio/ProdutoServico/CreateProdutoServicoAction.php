<?php

namespace App\Actions\Comercial\TabelaDeApoio\ProdutoServico;

use App\Repositories\Comercial\ProdutoServicoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateProdutoServicoAction
{
    public function __construct(private readonly ProdutoServicoRepository $repository) {}

    public function execute(array $data): array
    {
        if ($this->repository->existsByNome($data['nome'])) {
            throw new DomainException('Já existe um produto/serviço com este nome.');
        }

        $payload = [
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'nome' => $data['nome'],
            'codigo' => $data['codigo'],
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
            'empresa_uuid' => $data['empresa_uuid'],
        ];

        $produtoServico = DB::transaction(fn () => $this->repository->create($payload));

        return ['data' => $produtoServico];
    }
}
