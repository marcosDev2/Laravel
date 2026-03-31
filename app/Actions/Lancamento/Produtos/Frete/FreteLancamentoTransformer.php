<?php

namespace App\Actions\Lancamento\Produtos\Frete;

use App\Models\Faturamento\LancamentoItem;

class FreteLancamentoTransformer
{
    public function toResponse(LancamentoItem $item): array
    {
        return [
            'sucesso' => 'Documento lancado com sucesso!',
            'lancamento_uuid' => $item->uuid,
        ];
    }
}
