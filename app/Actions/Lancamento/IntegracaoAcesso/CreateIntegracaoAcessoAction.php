<?php

namespace App\Actions\Lancamento\IntegracaoAcesso;

use App\Actions\Lancamento\Support\IntegracaoAcessoProdutoPreset;
use App\Repositories\Lancamento\IntegracaoAcessoRepository;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreateIntegracaoAcessoAction
{
    use FormatsIntegracaoAcesso;

    public function __construct(
        private readonly IntegracaoAcessoRepository $repository,
    ) {
    }

    public function execute(array $data): array
    {
        $produtoCodigo = IntegracaoAcessoProdutoPreset::normalize($data['produto_codigo'] ?? null);
        $produto = $this->repository->findProdutoByCodigo($produtoCodigo);

        if ($produto === null) {
            throw new HttpException(422, 'Produto informado nao foi encontrado.');
        }

        if ($this->repository->existsByTransportadoraAndProdutoUuid($data['transportadora_uuid'], $produto->uuid)) {
            throw new HttpException(422, 'Ja existe acesso de integracao para a transportadora e produto informados.');
        }

        $parametros = is_array($data['parametros'] ?? null) ? $data['parametros'] : [];
        IntegracaoAcessoProdutoPreset::validateParametrosOrFail($produtoCodigo, $parametros);

        $acesso = $this->repository->create([
            'transportadora_uuid' => $data['transportadora_uuid'],
            'produto_uuid' => $produto->uuid,
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
            'parametros' => $parametros,
        ], array_values($data['emitente_uuids'] ?? []));

        return $this->formatAcesso($acesso);
    }
}
