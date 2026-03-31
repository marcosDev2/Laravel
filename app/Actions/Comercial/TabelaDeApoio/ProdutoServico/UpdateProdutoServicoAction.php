<?php

namespace App\Actions\Comercial\TabelaDeApoio\ProdutoServico;

use App\Repositories\Comercial\ProdutoServicoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateProdutoServicoAction
{
    public function __construct(private readonly ProdutoServicoRepository $repository) {}

    public function execute(string $uuid, array $data): array
    {
        $produtoServico = $this->repository->findByUuidOrFail($uuid);

        if ($this->repository->existsByNome($data['nome'], $produtoServico->uuid)) {
            throw new DomainException('Já existe um produto/serviço com este nome.');
        }

        $payload = [
            'nome' => $data['nome'],
            'codigo' => $data['codigo'],
            'empresa_uuid' => $data['empresa_uuid'],
        ];

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        $produtoServico = DB::transaction(fn () => $this->repository->update($produtoServico, $payload));

        return ['data' => $produtoServico];
    }
}
