<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnexo;
use App\Services\Arquivos\ArquivoStorageService;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class DownloadFinanceiroFaturaAnexoAction
{
    public function __construct(private readonly ArquivoStorageService $arquivoStorageService)
    {
    }

    public function execute(string $faturaUuid, int $anexoId): StreamedResponse
    {
        $fatura = FinanceiroFatura::where('uuid', $faturaUuid)->firstOrFail();

        $anexo = FinanceiroFaturaAnexo::where('id', $anexoId)
            ->where(function ($query) use ($fatura) {
                $query->where('documento', $fatura->documento)
                    ->orWhere('fatura_id', $fatura->id);
            })
            ->firstOrFail();

        $payload = json_decode($anexo->anexo ?? '', true);

        if (json_last_error() !== JSON_ERROR_NONE || ! isset($payload['disk'], $payload['path'])) {
            throw new NotFoundHttpException('Metadados do arquivo inválidos.');
        }

        $downloadName = $anexo->documento
            ? $anexo->documento . '-' . basename($payload['path'])
            : basename($payload['path']);

        $downloadName = $this->sanitizeDownloadName($downloadName);

        return $this->arquivoStorageService->streamDownload(
            $payload['disk'],
            $payload['path'],
            $downloadName
        );
    }

    private function sanitizeDownloadName(string $name): string
    {
        $name = str_replace(['/', '\\'], '-', $name);

        return $name === '' ? 'arquivo' : $name;
    }
}
