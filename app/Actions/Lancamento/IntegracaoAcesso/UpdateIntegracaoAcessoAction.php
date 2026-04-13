<?php

namespace App\Actions\Lancamento\IntegracaoAcesso;

use App\Actions\Lancamento\Support\IntegracaoAcessoProdutoPreset;
use App\Repositories\Lancamento\IntegracaoAcessoRepository;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UpdateIntegracaoAcessoAction
{
    use FormatsIntegracaoAcesso;

    public function __construct(
        private readonly IntegracaoAcessoRepository $repository,
    ) {
    }

    public function execute(string $uuid, array $data): array
    {
        $acesso = $this->repository->findByUuidOrFail($uuid);

        if (array_key_exists('transportadora_uuid', $data) && $data['transportadora_uuid'] !== $acesso->transportadora_uuid) {
            throw new HttpException(422, 'Nao e permitido alterar a transportadora do acesso.');
        }

        $produtoCodigoAtual = IntegracaoAcessoProdutoPreset::normalize($acesso->produto?->codigo);
        $produtoCodigoNovo = array_key_exists('produto_codigo', $data)
            ? IntegracaoAcessoProdutoPreset::normalize($data['produto_codigo'])
            : $produtoCodigoAtual;

        if ($produtoCodigoNovo !== $produtoCodigoAtual) {
            throw new HttpException(422, 'Nao e permitido alterar o produto do acesso.');
        }

        $parametrosAtuais = is_array($acesso->parametros) ? $acesso->parametros : [];
        $parametrosNovos = array_key_exists('parametros', $data) && is_array($data['parametros'])
            ? $data['parametros']
            : $parametrosAtuais;

        IntegracaoAcessoProdutoPreset::validateParametrosOrFail($produtoCodigoAtual, $parametrosNovos);

        $emitenteUuids = array_key_exists('emitente_uuids', $data)
            ? array_values($data['emitente_uuids'] ?? [])
            : null;

        $payload = [];

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        if (array_key_exists('parametros', $data)) {
            $payload['parametros'] = $parametrosNovos;
        }

        $acesso = $this->repository->update($acesso, $payload, $emitenteUuids);

        return $this->formatAcesso($acesso);
    }
}
