<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\FaturaStatus;
use App\Enums\HistoricoTipo;
use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Services\Arquivos\ArquivoStorageService;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorHistoricoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class CreateFinanceiroFaturaAction
{
    public function __construct(
        private readonly ArquivoStorageService $arquivoStorageService,
        private readonly FinanceiroFaturaRepository $financeiroFaturaRepository,
        private readonly ContabilizacaoPorHistoricoService $contabilizacaoPorHistoricoService,
    ) {
    }

    /**
     * @param  array  $data
     * @param  array<int, UploadedFile>  $arquivos
     */
    public function execute(array $data, array $arquivos = []): Collection
    {
        $files = $this->filterFiles($arquivos);
        $storedForRollback = [];

        try {
            return DB::transaction(function () use ($data, $files, &$storedForRollback) {
                $pessoa = Pessoa::where('uuid', $data['pessoa_uuid'])->firstOrFail();
                $empresa = Empresa::where('uuid', $data['empresa_uuid'])->firstOrFail();
                $historico = Historico::where('uuid', $data['historico_uuid'])->firstOrFail();
                $centroCusto = CentroDeCusto::where('uuid', $data['centro_custo_uuid'])->firstOrFail();
                $contaFluxo = PlanoDeContas::where('uuid', $data['conta_fluxo_uuid'])->firstOrFail();
                $categoriaFinanceira = FinanceiroCategoria::where('uuid', $data['categoria_financeira_uuid'])->firstOrFail();

                $tipoValue = $data['tipo'] ?? $historico->tipo;
                $tipoValue = $tipoValue === null ? null : HistoricoTipo::from((int) $tipoValue)->value;
                $adiantamento = (bool) ($data['adiantamento'] ?? false);

                $totalParcelas = count($data['parcelas']);
                $createdFaturas = new Collection();
                $parcelamentoSerial = $this->financeiroFaturaRepository->reserveParcelamentoSerial();

                foreach ($data['parcelas'] as $index => $parcela) {
                    $numeroParcela = $index + 1;

                    $fatura = $this->financeiroFaturaRepository->create([
                        'uuid' => (string) Str::uuid(),
                        'pessoa_uuid' => $pessoa->uuid,
                        'empresa_uuid' => $empresa->uuid,
                        'historico_uuid' => $historico->uuid,
                        'centro_custo_uuid' => $centroCusto->uuid,
                        'conta_fluxo_uuid' => $contaFluxo->uuid,
                        'categoria_financeira_uuid' => $categoriaFinanceira->uuid,
                        'status_fatura_personalizado_uuid' => $data['status_fatura_personalizado_uuid'] ?? null,
                        'tipo' => $tipoValue,
                        'parcelamento_serial' => $parcelamentoSerial,
                        'documento' => $data['documento'],
                        'serie' => $data['serie'] ?? null,
                        'emissao' => $data['data_emissao'],
                        'lancamento' => $data['data_lancamento'],
                        'vencimento' => $parcela['data_vencimento'],
                        'valor' => $parcela['valor'],
                        'observacao' => $parcela['observacao'] ?? null,
                        'numero_parcela' => $numeroParcela,
                        'total_parcelas' => $totalParcelas,
                        'status' => FaturaStatus::ABERTA, // Default status
                        'adiantamento' => $adiantamento,
                    ]);

                    $createdFaturas->push($fatura);

                    $this->contabilizacaoPorHistoricoService->contabilizar([
                        'empresa_uuid' => $empresa->uuid,
                        'pessoa_uuid' => $pessoa->uuid,
                        'historico_uuid' => $historico->uuid,
                        'valor' => $parcela['valor'],
                        'data_lancamento' => $data['data_lancamento'],
                        'documento' => $data['documento'] ?? null,
                    ]);
                }

                if ($files !== [] && $createdFaturas->isNotEmpty()) {
                    $storedForRollback = array_merge(
                        $storedForRollback,
                        $this->handleAttachments($createdFaturas->first(), $files)
                    );
                }

                if (!empty($data['anotacoes']) && $createdFaturas->isNotEmpty()) {
                    $this->handleAnotacoes(
                        $createdFaturas->first(),
                        $data['anotacoes'],
                        Auth::user()?->name
                    );
                }

                return $createdFaturas;
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedForRollback);
            throw $exception;
        }
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, array{disk: string, path: string}>
     */
    private function handleAttachments(FinanceiroFatura $fatura, array $files): array
    {
        $documento = $fatura->documento ?: $fatura->uuid;

        $metaList = $this->arquivoStorageService->storeMany(
            $files,
            [
                'context' => 'financeiro',
                'ref_type' => 'fatura',
                'ref_id' => $documento,
            ],
            (bool) config('arquivos.default_private', true)
        );

        $storedForRollback = [];

        foreach ($metaList as $meta) {
            $payload = json_encode([
                'disk' => $meta['disk'],
                'path' => $meta['path'],
            ], JSON_UNESCAPED_SLASHES);

            if ($payload === false) {
                $payload = $meta['disk'] . ':' . $meta['path'];
            }

            $this->financeiroFaturaRepository->createAnexo($fatura, [
                'documento' => $documento,
                'nome_original' => $meta['original_name'] ?? null,
                'data_anexo' => now()->toDateString(),
                'usuario_anexo' => Auth::user()?->name,
                'anexo' => $payload,
            ]);

            $storedForRollback[] = [
                'disk' => $meta['disk'],
                'path' => $meta['path'],
            ];
        }

        return $storedForRollback;
    }

    /**
     * @param  array<int, mixed>  $files
     * @return array<int, UploadedFile>
     */
    private function filterFiles(array $files): array
    {
        return array_values(array_filter($files, static fn($file) => $file instanceof UploadedFile));
    }

    private function handleAnotacoes(FinanceiroFatura $fatura, array $anotacoes, ?string $defaultUsuario = null): void
    {
        foreach ($anotacoes as $entry) {
            if (!is_array($entry) || ($entry['anotacao'] ?? null) === null) {
                continue;
            }

            $this->financeiroFaturaRepository->createAnotacao($fatura, [
                'documento' => $fatura->documento ?: $fatura->uuid,
                'usuario_anotacao' => $entry['usuario_anotacao'] ?? $defaultUsuario,
                'anotacao' => $entry['anotacao'],
            ]);
        }
    }

    /**
     * @param  array<int, array{disk: string, path: string}>  $storedFiles
     */
    private function cleanupStoredFiles(array $storedFiles): void
    {
        foreach ($storedFiles as $meta) {
            if (!isset($meta['disk'], $meta['path'])) {
                continue;
            }

            try {
                $this->arquivoStorageService->deleteByPath($meta['disk'], $meta['path']);
            } catch (Throwable) {
                // falha de limpeza não deve impedir o erro original
            }
        }
    }
}
