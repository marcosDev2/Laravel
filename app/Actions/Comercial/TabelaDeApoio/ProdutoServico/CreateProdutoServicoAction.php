<?php

namespace App\Actions\Comercial\TabelaDeApoio\ProdutoServico;

use App\Actions\Comercial\TabelaDeApoio\ProdutoServico\Concerns\FormatsProdutoServico;
use App\Repositories\Comercial\CategoriaProdutoServicoRepository;
use App\Repositories\Comercial\ProdutoServicoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateProdutoServicoAction
{
    use FormatsProdutoServico;

    public function __construct(
        private readonly ProdutoServicoRepository $repository,
        private readonly CategoriaProdutoServicoRepository $categoriaRepository
    ) {
    }

    public function execute(array $data): array
    {
        if ($this->repository->existsByNome($data['nome'])) {
            throw new DomainException('Já existe um produto/serviço com este nome.');
        }

        $categoriaProdutoServico = $this->categoriaRepository->findActiveByUuid(
            $data['categoria_produto_servicos_uuid']
        );

        if ($categoriaProdutoServico === null) {
            throw new DomainException('A categoria de produto/servico informada nao foi encontrada ou esta inativa.');
        }

        $payload = [
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'nome' => $data['nome'],
            'codigo' => $data['codigo'],
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
            'empresa_uuid' => $data['empresa_uuid'],
            'categoria_produto_servicos_uuid' => $categoriaProdutoServico->uuid,
        ];

        $produtoServico = DB::transaction(fn () => $this->repository->create($payload));
        $produtoServico = $this->repository->findByUuidForComercialOrFail($produtoServico->uuid);

        return ['data' => $this->formatProdutoServico($produtoServico)];
    }
}
