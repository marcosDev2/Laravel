<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Throwable;

class AttachFinanceiroFaturaAnexoAction
{
    public function __construct(
        private readonly ArquivoStorageService $arquivoStorageService,
        private readonly FinanceiroFaturaRepository $financeiroFaturaRepository,
    ) {
    }

    /**
     * @param  array<int, UploadedFile>  $arquivos
     */
    public function execute(string $faturaUuid, array $arquivos = []): Collection
    {
        $files = $this->filterFiles($arquivos);
        if ($files === []) {
            return collect();
        }

        $storedForRollback = [];

        try {
            $fatura = $this->financeiroFaturaRepository->findByUuidOrFail($faturaUuid);
            $documento = $fatura->documento ?: $fatura->uuid;
            $createdAnexos = collect();

            $metaList = $this->arquivoStorageService->storeMany(
                $files,
                [
                    'context' => 'financeiro',
                    'ref_type' => 'fatura',
                    'ref_id' => $documento,
                ],
                (bool) config('arquivos.default_private', true)
            );

            foreach ($metaList as $meta) {
                $payload = json_encode([
                    'disk' => $meta['disk'],
                    'path' => $meta['path'],
                ], JSON_UNESCAPED_SLASHES);

                if ($payload === false) {
                    $payload = $meta['disk'] . ':' . $meta['path'];
                }

                $anexo = $this->financeiroFaturaRepository->createAnexo($fatura, [
                    'documento' => $documento,
                    'nome_original' => $meta['original_name'] ?? null,
                    'data_anexo' => now()->toDateString(),
                    'usuario_anexo' => Auth::user()?->name,
                    'anexo' => $payload,
                ]);

                $createdAnexos->push($anexo);

                $storedForRollback[] = [
                    'disk' => $meta['disk'],
                    'path' => $meta['path'],
                ];
            }

            return $createdAnexos;
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedForRollback);
            throw $exception;
        }
    }

    /**
     * @param  array<int, mixed>  $files
     * @return array<int, UploadedFile>
     */
    private function filterFiles(array $files): array
    {
        return array_values(array_filter($files, static fn ($file) => $file instanceof UploadedFile));
    }

    /**
     * @param  array<int, array{disk: string, path: string}>  $storedFiles
     */
    private function cleanupStoredFiles(array $storedFiles): void
    {
        foreach ($storedFiles as $meta) {
            if (! isset($meta['disk'], $meta['path'])) {
                continue;
            }

            try {
                $this->arquivoStorageService->deleteByPath($meta['disk'], $meta['path']);
            } catch (Throwable) {
                // ignora falha de limpeza
            }
        }
    }
}
