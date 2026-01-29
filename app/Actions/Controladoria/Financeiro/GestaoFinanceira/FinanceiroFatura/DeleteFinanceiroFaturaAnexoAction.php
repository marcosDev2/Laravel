<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Throwable;

class DeleteFinanceiroFaturaAnexoAction
{
    public function __construct(
        private readonly ArquivoStorageService $arquivoStorageService,
        private readonly FinanceiroFaturaRepository $financeiroFaturaRepository,
    ) {
    }

    public function execute(string $faturaUuid, string $anexoUuid): void
    {
        $fatura = $this->financeiroFaturaRepository->findByUuidOrFail($faturaUuid);
        $anexo = $this->financeiroFaturaRepository->findAnexoForFatura($fatura, $anexoUuid);

        $payload = json_decode($anexo->anexo ?? '', true);

        if (json_last_error() === JSON_ERROR_NONE && isset($payload['disk'], $payload['path'])) {
            try {
                $this->arquivoStorageService->deleteByPath($payload['disk'], $payload['path']);
            } catch (Throwable) {
                // se não conseguir remover do storage, ainda assim removemos o registro
            }
        }

        $this->financeiroFaturaRepository->deleteAnexo($anexo);
    }
}
