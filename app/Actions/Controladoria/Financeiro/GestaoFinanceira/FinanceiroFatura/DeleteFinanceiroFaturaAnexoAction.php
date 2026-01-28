<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnexo;
use App\Services\Arquivos\ArquivoStorageService;
use Throwable;

class DeleteFinanceiroFaturaAnexoAction
{
    public function __construct(private readonly ArquivoStorageService $arquivoStorageService)
    {
    }

    public function execute(string $faturaUuid, int $anexoId): void
    {
        $fatura = FinanceiroFatura::where('uuid', $faturaUuid)->firstOrFail();

        $anexo = FinanceiroFaturaAnexo::where('id', $anexoId)
            ->where(function ($query) use ($fatura) {
                $query->where('documento', $fatura->documento)
                    ->orWhere('fatura_id', $fatura->id);
            })
            ->firstOrFail();

        $payload = json_decode($anexo->anexo ?? '', true);

        if (json_last_error() === JSON_ERROR_NONE && isset($payload['disk'], $payload['path'])) {
            try {
                $this->arquivoStorageService->deleteByPath($payload['disk'], $payload['path']);
            } catch (Throwable) {
                // se não conseguir remover do storage, ainda assim removemos o registro
            }
        }

        $anexo->delete();
    }
}
