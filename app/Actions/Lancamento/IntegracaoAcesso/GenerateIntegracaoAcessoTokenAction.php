<?php

namespace App\Actions\Lancamento\IntegracaoAcesso;

use App\Actions\Lancamento\Support\IntegracaoAcessoProdutoPreset;
use App\Repositories\Lancamento\IntegracaoAcessoRepository;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GenerateIntegracaoAcessoTokenAction
{
    public function __construct(
        private readonly IntegracaoAcessoRepository $repository,
    ) {
    }

    public function execute(string $uuid): array
    {
        $acesso = $this->repository->findByUuidOrFail($uuid);

        if (! $acesso->ativo) {
            throw new HttpException(422, 'Acesso de integracao inativo.');
        }

        $produtoCodigo = IntegracaoAcessoProdutoPreset::normalize($acesso->produto?->codigo);
        $abilities = IntegracaoAcessoProdutoPreset::abilities($produtoCodigo);
        $token = $this->repository->issueToken($acesso, $abilities);

        return [
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'integracao_acesso_uuid' => $acesso->uuid,
            'produto_codigo' => $produtoCodigo,
            'abilities' => $abilities,
        ];
    }
}
