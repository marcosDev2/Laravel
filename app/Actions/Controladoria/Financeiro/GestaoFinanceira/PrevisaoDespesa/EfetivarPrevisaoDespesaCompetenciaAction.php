<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use App\Enums\FaturaStatus;
use App\Enums\HistoricoTipo;
use App\Enums\PrevisaoDespesaCompetenciaStatus;
use App\Enums\PrevisaoDespesaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesaCompetencia;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Repositories\Controladoria\Financeiro\PrevisaoDespesaRepository;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorHistoricoService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EfetivarPrevisaoDespesaCompetenciaAction
{
    public function __construct(
        private readonly PrevisaoDespesaRepository $repository,
        private readonly FinanceiroFaturaRepository $financeiroFaturaRepository,
        private readonly ContabilizacaoPorHistoricoService $contabilizacaoPorHistoricoService,
    ) {
    }

    public function execute(string $competenciaUuid, array $data): array
    {
        return DB::transaction(function () use ($competenciaUuid, $data): array {
            $competencia = $this->repository->findCompetenciaByUuidForUpdateOrFail($competenciaUuid, ['previsao']);
            $previsao = $this->repository->findByUuidForUpdateOrFail($competencia->previsao_despesa_uuid);

            $statusCompetencia = $this->resolveStatusCompetencia($competencia);
            if ($statusCompetencia === PrevisaoDespesaCompetenciaStatus::EFETIVADA->value) {
                throw new DomainException('Competência já efetivada.');
            }

            $valor = round((float) $data['valor'], 2);
            $dataEmissao = CarbonImmutable::parse($data['data_emissao'])->toDateString();
            $documento = trim((string) $data['documento']);
            $serie = trim((string) $data['serie']);
            $parcelamentoSerial = $this->financeiroFaturaRepository->reserveParcelamentoSerial();

            $fatura = $this->financeiroFaturaRepository->create([
                'uuid' => (string) Str::uuid(),
                'empresa_uuid' => $previsao->empresa_uuid,
                'uuid_pessoa' => $previsao->uuid_pessoa,
                'pessoa_uuid' => $previsao->pessoa_uuid,
                'historico_uuid' => $previsao->historico_uuid,
                'categoria_financeira_uuid' => $previsao->categoria_financeira_uuid,
                'centro_custo_uuid' => $previsao->centro_custo_uuid,
                'conta_fluxo_uuid' => $previsao->conta_fluxo_uuid,
                'status_fatura_personalizado_uuid' => $previsao->status_fatura_personalizado_uuid,
                'tipo' => HistoricoTipo::SAIDA->value,
                'documento' => $documento,
                'serie' => $serie,
                'emissao' => $dataEmissao,
                'lancamento' => $dataEmissao,
                'vencimento' => $competencia->data_vencimento?->toDateString(),
                'data_baixa' => null,
                'valor_baixa' => null,
                'juros' => null,
                'multa' => null,
                'desconto' => null,
                'numero_parcela' => 1,
                'total_parcelas' => 1,
                'valor' => $valor,
                'observacao' => $this->resolveObservacaoFatura($previsao->observacao, $previsao->uuid, $competencia->uuid),
                'status' => FaturaStatus::ABERTA,
                'adiantamento' => false,
                'renegociada' => false,
                'parcelamento_serial' => $parcelamentoSerial,
            ]);

            $this->contabilizacaoPorHistoricoService->contabilizar([
                'uuid_pessoa' => $previsao->uuid_pessoa,
                'pessoa_uuid' => $previsao->pessoa_uuid,
                'historico_uuid' => $previsao->historico_uuid,
                'valor' => $valor,
                'data_lancamento' => $dataEmissao,
                'documento' => $documento,
            ]);

            $this->repository->updateCompetencia($competencia, [
                'status' => PrevisaoDespesaCompetenciaStatus::EFETIVADA->value,
                'efetivada_em' => now(),
                'data_emissao_efetivada' => $dataEmissao,
                'valor_efetivado' => $valor,
                'financeiro_fatura_uuid' => $fatura->uuid,
            ]);

            if ($this->repository->countCompetenciasPendentes($previsao->uuid) === 0) {
                $this->repository->update($previsao, [
                    'status' => PrevisaoDespesaStatus::CONCLUIDA->value,
                ]);
            }

            return [
                'data' => [
                    'previsao_uuid' => $previsao->uuid,
                    'competencia_uuid' => $competencia->uuid,
                    'financeiro_fatura_uuid' => $fatura->uuid,
                    'status_competencia' => PrevisaoDespesaCompetenciaStatus::EFETIVADA->value,
                    'data_emissao' => $dataEmissao,
                    'data_vencimento' => $competencia->data_vencimento?->toDateString(),
                    'valor' => $valor,
                ],
            ];
        });
    }

    private function resolveStatusCompetencia(PrevisaoDespesaCompetencia $competencia): ?string
    {
        $status = $competencia->status;

        if ($status instanceof PrevisaoDespesaCompetenciaStatus) {
            return $status->value;
        }

        return is_string($status) ? $status : null;
    }

    private function resolveObservacaoFatura(?string $observacaoAtual, string $previsaoUuid, string $competenciaUuid): string
    {
        $marcador = sprintf(
            '[PREVISAO_DESPESA_UUID:%s][PREVISAO_COMPETENCIA_UUID:%s]',
            $previsaoUuid,
            $competenciaUuid
        );

        $observacaoAtual = trim((string) $observacaoAtual);
        if ($observacaoAtual === '') {
            return $marcador;
        }

        return $observacaoAtual . PHP_EOL . $marcador;
    }
}
