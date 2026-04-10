<?php

namespace App\Actions\Comercial\TabelaDeApoio\ProdutoServico;

use App\Actions\Comercial\TabelaDeApoio\ProdutoServico\Concerns\FormatsProdutoServico;
use App\Repositories\Comercial\CategoriaProdutoServicoRepository;
use App\Repositories\Comercial\ProdutoServicoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateProdutoServicoAction
{
    use FormatsProdutoServico;

    public function __construct(
        private readonly ProdutoServicoRepository $repository,
        private readonly CategoriaProdutoServicoRepository $categoriaRepository
    ) {
    }

    public function execute(string $uuid, array $data): array
    {
        $produtoServico = $this->repository->findByUuidOrFail($uuid);

        if ($this->repository->existsByNome($data['nome'], $produtoServico->uuid)) {
            throw new DomainException('Já existe um produto/serviço com este nome.');
        }

        $categoriaProdutoServico = $this->categoriaRepository->findActiveByUuid(
            $data['categoria_produto_servicos_uuid']
        );

        if ($categoriaProdutoServico === null) {
            throw new DomainException('A categoria de produto/servico informada nao foi encontrada ou esta inativa.');
        }

        $payload = [
            'nome' => $data['nome'],
            'categoria_produto_servicos_uuid' => $categoriaProdutoServico->uuid,
        ];

        if (array_key_exists('codigo', $data)) {
            $payload['codigo'] = $data['codigo'];
        }

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        $produtoServico = DB::transaction(fn () => $this->repository->update($produtoServico, $payload));
        $produtoServico = $this->repository->findByUuidForComercialOrFail($produtoServico->uuid);

        return ['data' => $this->formatProdutoServico($produtoServico)];
    }
}
