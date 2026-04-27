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
use App\Repositories\Crm\EmpresaRepository;
use App\Services\Arquivos\ArquivoStorageService;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorHistoricoService;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorOperacaoPadraoService;
use App\Services\Controladoria\EmpresaCadastroCompatibilityService;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class CreateFinanceiroFaturaAction
{
    private const OPERACAO_ADIANTAMENTO_CLIENTE_UUID = '051b1b89-56a8-4e62-937e-2195e4ce874e';
    private const OPERACAO_ADIANTAMENTO_FORNECEDOR_UUID = '35150aca-4348-47ac-867c-273f2c1362fd';

    public function __construct(
        private readonly ArquivoStorageService $arquivoStorageService,
        private readonly FinanceiroFaturaRepository $financeiroFaturaRepository,
        private readonly ContabilizacaoPorHistoricoService $contabilizacaoPorHistoricoService,
        private readonly ContabilizacaoPorOperacaoPadraoService $contabilizacaoPorOperacaoPadraoService,
        private readonly EmpresaRepository $empresaRepository,
        private readonly EmpresaCadastroCompatibilityService $compatibilityService,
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
                $empresa = $this->resolveEmpresa($data);
                $historico = Historico::where('uuid', $data['historico_uuid'])->firstOrFail();
                $centroCusto = CentroDeCusto::where('uuid', $data['centro_custo_uuid'])->firstOrFail();
                $contaFluxo = PlanoDeContas::where('uuid', $data['conta_fluxo_uuid'])->firstOrFail();
                $categoriaFinanceira = FinanceiroCategoria::where('uuid', $data['categoria_financeira_uuid'])->firstOrFail();

                $this->compatibilityService->assertHistoricoSupportsEmpresas($historico->uuid, [$empresa->pessoa_uuid]);
                $this->compatibilityService->assertPlanoSupportsEmpresas($historico->conta_debito_uuid, [$empresa->pessoa_uuid], 'Conta de débito');
                $this->compatibilityService->assertPlanoSupportsEmpresas($historico->conta_credito_uuid, [$empresa->pessoa_uuid], 'Conta de crédito');
                $this->compatibilityService->assertCentroDeCustoSupportsEmpresas($centroCusto->uuid, [$empresa->pessoa_uuid]);
                $this->compatibilityService->assertPlanoSupportsEmpresas($contaFluxo->uuid, [$empresa->pessoa_uuid], 'Conta de fluxo', true);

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
                        'uuid_pessoa' => $empresa->pessoa_uuid,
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
                }

                $this->contabilizarCadastroConsolidado(
                    data: $data,
                    empresa: $empresa,
                    pessoa: $pessoa,
                    historico: $historico,
                    tipoValue: $tipoValue,
                    adiantamento: $adiantamento
                );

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

    private function resolveEmpresa(array $data): Empresa
    {
        $uuidPessoa = trim((string) ($data['uuid_pessoa'] ?? ''));

        if ($uuidPessoa === '') {
            throw new DomainException('uuid_pessoa é obrigatório.');
        }

        return $this->empresaRepository->getByPessoaUuid($uuidPessoa);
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

    private function resolveOperacaoPadraoAdiantamentoUuid(?int $tipo): string
    {
        if ($tipo === null) {
            throw new DomainException('Tipo é obrigatório quando adiantamento for true (ENTRADA ou SAIDA).');
        }

        return match ($tipo) {
            HistoricoTipo::ENTRADA->value => self::OPERACAO_ADIANTAMENTO_CLIENTE_UUID,
            HistoricoTipo::SAIDA->value => self::OPERACAO_ADIANTAMENTO_FORNECEDOR_UUID,
            default => throw new DomainException('Tipo inválido para adiantamento.'),
        };
    }

    protected function contabilizarCadastroConsolidado(
        array $data,
        Empresa $empresa,
        Pessoa $pessoa,
        Historico $historico,
        ?int $tipoValue,
        bool $adiantamento
    ): void {
        $valorTotal = round(array_reduce(
            $data['parcelas'] ?? [],
            static fn (float $carry, array $parcela): float => $carry + round((float) ($parcela['valor'] ?? 0), 2),
            0.0
        ), 2);

        $contabilizacaoPayload = [
            'uuid_pessoa' => $empresa->pessoa_uuid,
            'pessoa_uuid' => $pessoa->uuid,
            'valor' => $valorTotal,
            'data_lancamento' => $data['data_lancamento'],
            'documento' => $data['documento'] ?? null,
        ];

        if ($adiantamento) {
            $this->contabilizacaoPorOperacaoPadraoService->contabilizar(array_merge(
                $contabilizacaoPayload,
                [
                    'operacao_padrao_uuid' => $this->resolveOperacaoPadraoAdiantamentoUuid($tipoValue),
                ]
            ));

            return;
        }

        $this->contabilizacaoPorHistoricoService->contabilizar(array_merge(
            $contabilizacaoPayload,
            [
                'historico_uuid' => $historico->uuid,
            ]
        ));
    }
}
