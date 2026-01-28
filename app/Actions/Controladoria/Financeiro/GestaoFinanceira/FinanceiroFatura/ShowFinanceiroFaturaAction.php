<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;


class ShowFinanceiroFaturaAction
{
    public function execute(string $uuid)
    {
        $item = FinanceiroFatura::with([
            'anotacoes',
            'anexos',
            'empresa',
            'pessoa',
            'historico',
            'categoriaFinanceira',
            'centroDeCusto',
            'contaFluxo',
        ])->where('uuid', $uuid)->firstOrFail();

        return [
            'data' => $item,
            'arquivos' => $this->formatAnexos($item->anexos),
        ];
    }

    private function formatAnexos($anexos): array
    {
        return $anexos->map(function ($anexo) {
            return [
                'id' => $anexo->id,
                'documento' => $anexo->documento,
                'data_anexo' => $anexo->data_anexo,
                'usuario_anexo' => $anexo->usuario_anexo,
                'arquivo' => $this->decodeAnexo($anexo->anexo),
                'created_at' => $anexo->created_at,
                'updated_at' => $anexo->updated_at,
            ];
        })->all();
    }

    private function decodeAnexo(?string $payload): array
    {
        if ($payload === null) {
            return [];
        }

        $decoded = json_decode($payload, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        return ['raw' => $payload];
    }
}
