<?php

namespace App\Actions\Comercial\TabelaDeApoio\ProdutoServico\Concerns;

use App\Models\Comercial\TabelaDeApoio\CategoriaProdutoServico;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;

trait FormatsProdutoServico
{
    protected function formatProdutoServico(ProdutoServico $produtoServico): array
    {
        return [
            'uuid' => $produtoServico->uuid,
            'nome' => $produtoServico->nome,
            'codigo' => $produtoServico->codigo,
            'ativo' => (bool) $produtoServico->ativo,
            'empresa_uuid' => $produtoServico->empresa_uuid,
            'categoria_produto_servicos' => $this->formatCategoriaProdutoServico(
                $produtoServico->categoriaProdutoServico
            ),
        ];
    }

    protected function formatProdutoServicoCollection(array $produtoServicos): array
    {
        return array_map(
            fn (ProdutoServico $produtoServico) => $this->formatProdutoServico($produtoServico),
            $produtoServicos
        );
    }

    private function formatCategoriaProdutoServico(?CategoriaProdutoServico $categoriaProdutoServico): ?array
    {
        if ($categoriaProdutoServico === null) {
            return null;
        }

        return [
            'uuid' => $categoriaProdutoServico->uuid,
            'nome' => $categoriaProdutoServico->nome,
            'ativo' => (bool) $categoriaProdutoServico->ativo,
        ];
    }
}
