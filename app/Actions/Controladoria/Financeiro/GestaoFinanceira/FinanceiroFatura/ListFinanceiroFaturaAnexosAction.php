<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use Illuminate\Support\Collection;

class ListFinanceiroFaturaAnexosAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $fatura = $this->repository->findByUuidOrFail($uuid, ['anexos']);

        return [
            'data' => $this->formatAnexos($fatura->anexos),
        ];
    }

    private function formatAnexos(Collection $anexos): array
    {
        return $anexos->map(function ($anexo) {
            return [
                'uuid' => $anexo->uuid,
                'documento' => $anexo->documento,
                'nome_original' => $anexo->nome_original,
                'parcelamento_serial' => $anexo->parcelamento_serial,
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
