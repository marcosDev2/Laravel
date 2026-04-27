<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use App\Enums\HistoricoTipo;
use App\Enums\PrevisaoDespesaCompetenciaStatus;
use App\Enums\PrevisaoDespesaStatus;
use App\Models\Auth\PersonalAccessToken;
use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesa;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesaCompetencia;
use App\Models\Controladoria\Financeiro\StatusFaturaPersonalizado;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Repositories\Controladoria\Financeiro\PrevisaoDespesaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Services\Controladoria\EmpresaCadastroCompatibilityService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UpdatePrevisaoDespesaAction
{
    private const JANELA_MESES_TEMPO_INDEFINIDO = 12;

    public function __construct(
        private readonly PrevisaoDespesaRepository $repository,
        private readonly EmpresaRepository $empresaRepository,
        private readonly EmpresaCadastroCompatibilityService $compatibilityService,
    ) {
    }

    public function execute(string $uuid, array $data): PrevisaoDespesa
    {
        return DB::transaction(function () use ($uuid, $data): PrevisaoDespesa {
            $previsao = $this->repository->findByUuidForUpdateOrFail($uuid);
            $empresa = $this->resolveAndValidateContext($data);
            $tempoIndefinido = $this->resolveTempoIndefinido($data);
            $quantidadeMeses = $this->resolveQuantidadeMeses($data, $tempoIndefinido);

            $this->repository->update($previsao, [
                'empresa_uuid' => $empresa->uuid,
                'uuid_pessoa' => $empresa->pessoa_uuid,
                'pessoa_uuid' => $data['pessoa_uuid'],
                'historico_uuid' => $data['historico_uuid'],
                'categoria_financeira_uuid' => $data['categoria_financeira_uuid'],
                'centro_custo_uuid' => $data['centro_custo_uuid'],
                'conta_fluxo_uuid' => $data['conta_fluxo_uuid'],
                'status_fatura_personalizado_uuid' => $data['status_fatura_personalizado_uuid'] ?? null,
                'descricao' => $data['descricao'] ?? null,
                'observacao' => $data['observacao'] ?? null,
                'data_inicial_vencimento' => CarbonImmutable::parse($data['data_inicial_vencimento'])->toDateString(),
                'tempo_indefinido' => $tempoIndefinido,
                'quantidade_meses' => $quantidadeMeses,
                'valor_previsto' => round((float) $data['valor_previsto'], 2),
            ]);

            $competenciasPlanejadas = $this->buildCompetencias(
                (string) $data['data_inicial_vencimento'],
                $quantidadeMeses,
                (float) $data['valor_previsto']
            );
            $competenciasAtuais = $this->repository->findCompetenciasByPrevisaoUuidForUpdate($previsao->uuid);

            $this->syncPendingCompetencias($previsao, $competenciasPlanejadas, $competenciasAtuais->all());

            $status = $this->repository->countCompetenciasPendentes($previsao->uuid) > 0
                ? PrevisaoDespesaStatus::ATIVA->value
                : PrevisaoDespesaStatus::CONCLUIDA->value;

            $this->repository->update($previsao, [
                'status' => $status,
            ]);

            return $previsao->fresh(['competencias']);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $competenciasPlanejadas
     * @param  array<int, PrevisaoDespesaCompetencia>  $competenciasAtuais
     */
    protected function syncPendingCompetencias(
        PrevisaoDespesa $previsao,
        array $competenciasPlanejadas,
        array $competenciasAtuais
    ): void {
        $referenciasEfetivadas = [];
        $competenciasPendentesPorReferencia = [];

        foreach ($competenciasAtuais as $competenciaAtual) {
            $status = $this->resolveCompetenciaStatus($competenciaAtual);
            if ($status === PrevisaoDespesaCompetenciaStatus::EFETIVADA->value) {
                $referenciasEfetivadas[$competenciaAtual->referencia] = true;
                continue;
            }

            $competenciasPendentesPorReferencia[$competenciaAtual->referencia] = $competenciaAtual;
        }

        $competenciasPlanejadasPorReferencia = [];
        foreach ($competenciasPlanejadas as $competenciaPlanejada) {
            $referencia = (string) $competenciaPlanejada['referencia'];
            if (isset($referenciasEfetivadas[$referencia])) {
                continue;
            }

            $competenciasPlanejadasPorReferencia[$referencia] = $competenciaPlanejada;
        }

        foreach ($competenciasPendentesPorReferencia as $referencia => $competenciaPendente) {
            if (!isset($competenciasPlanejadasPorReferencia[$referencia])) {
                $this->repository->deleteCompetencia($competenciaPendente);
                continue;
            }

            $competenciaPlanejada = $competenciasPlanejadasPorReferencia[$referencia];
            $this->repository->updateCompetencia($competenciaPendente, [
                'data_vencimento' => $competenciaPlanejada['data_vencimento'],
                'valor_previsto' => $competenciaPlanejada['valor_previsto'],
                'status' => PrevisaoDespesaCompetenciaStatus::PENDENTE->value,
            ]);

            unset($competenciasPlanejadasPorReferencia[$referencia]);
        }

        $this->repository->createCompetencias($previsao, array_values($competenciasPlanejadasPorReferencia));
    }

    private function resolveAndValidateContext(array $data): Empresa
    {
        $empresa = $this->resolveEmpresa($data);

        $pessoa = Pessoa::query()->where('uuid', $data['pessoa_uuid'])->first();
        if (!$pessoa) {
            throw new DomainException('Pessoa não encontrada.');
        }

        $historico = Historico::query()->where('uuid', $data['historico_uuid'])->first();
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        if ((int) $historico->tipo?->value !== HistoricoTipo::SAIDA->value) {
            throw new DomainException('Histórico informado deve ser do tipo SAÍDA para previsão de despesas.');
        }

        $categoria = FinanceiroCategoria::query()->where('uuid', $data['categoria_financeira_uuid'])->first();
        if (!$categoria) {
            throw new DomainException('Categoria financeira não encontrada.');
        }

        if ((int) $categoria->tipo?->value !== HistoricoTipo::SAIDA->value) {
            throw new DomainException('Categoria financeira informada deve ser do tipo SAÍDA.');
        }

        $this->compatibilityService->assertHistoricoSupportsEmpresas($historico->uuid, [$empresa->pessoa_uuid]);
        $this->compatibilityService->assertPlanoSupportsEmpresas($historico->conta_debito_uuid, [$empresa->pessoa_uuid], 'Conta de débito');
        $this->compatibilityService->assertPlanoSupportsEmpresas($historico->conta_credito_uuid, [$empresa->pessoa_uuid], 'Conta de crédito');

        if (!empty($categoria->historico_uuid) && (string) $categoria->historico_uuid !== (string) $historico->uuid) {
            throw new DomainException('Categoria financeira informada não é compatível com o histórico.');
        }

        if (!CentroDeCusto::query()->where('uuid', $data['centro_custo_uuid'])->exists()) {
            throw new DomainException('Centro de custo não encontrado.');
        }
        $this->compatibilityService->assertCentroDeCustoSupportsEmpresas($data['centro_custo_uuid'], [$empresa->pessoa_uuid]);

        if (!PlanoDeContas::query()->where('uuid', $data['conta_fluxo_uuid'])->exists()) {
            throw new DomainException('Conta de fluxo não encontrada.');
        }
        $this->compatibilityService->assertPlanoSupportsEmpresas($data['conta_fluxo_uuid'], [$empresa->pessoa_uuid], 'Conta de fluxo', true);

        if (
            !empty($data['status_fatura_personalizado_uuid']) &&
            !StatusFaturaPersonalizado::query()->where('uuid', $data['status_fatura_personalizado_uuid'])->exists()
        ) {
            throw new DomainException('Status personalizado não encontrado.');
        }

        return $empresa;
    }

    protected function resolveEmpresa(array $data): Empresa
    {
        $uuidPessoa = trim((string) ($data['uuid_pessoa'] ?? ''));
        if ($uuidPessoa !== '') {
            return $this->empresaRepository->getByPessoaUuid($uuidPessoa);
        }

        $user = Auth::user();
        $token = PersonalAccessToken::fromAccessToken($user?->currentAccessToken());
        $contextoPessoaUuid = trim((string) ($token?->contexto_pessoa_uuid ?? ''));

        if ($contextoPessoaUuid !== '') {
            return $this->empresaRepository->getByPessoaUuid($contextoPessoaUuid);
        }

        throw new DomainException('Empresa não encontrada no contexto ativo.');
    }

    private function resolveTempoIndefinido(array $data): bool
    {
        return filter_var($data['tempo_indefinido'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    private function resolveQuantidadeMeses(array $data, bool $tempoIndefinido): int
    {
        if ($tempoIndefinido) {
            return self::JANELA_MESES_TEMPO_INDEFINIDO;
        }

        return (int) $data['quantidade_meses'];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildCompetencias(
        string $dataInicialVencimento,
        int $quantidadeMeses,
        float $valorPrevisto
    ): array {
        $dataInicial = CarbonImmutable::parse($dataInicialVencimento);
        $diaOriginal = (int) $dataInicial->day;
        $valorNormalizado = round($valorPrevisto, 2);
        $competencias = [];

        for ($i = 0; $i < $quantidadeMeses; $i++) {
            $mesBase = $dataInicial->startOfMonth()->addMonths($i);
            $diaFinal = min($diaOriginal, $mesBase->daysInMonth);
            $vencimento = $mesBase->setDay($diaFinal);

            $competencias[] = [
                'referencia' => $vencimento->format('Y-m'),
                'data_vencimento' => $vencimento->toDateString(),
                'valor_previsto' => $valorNormalizado,
                'status' => PrevisaoDespesaCompetenciaStatus::PENDENTE->value,
            ];
        }

        return $competencias;
    }

    private function resolveCompetenciaStatus(PrevisaoDespesaCompetencia $competencia): ?string
    {
        $status = $competencia->status;

        if ($status instanceof PrevisaoDespesaCompetenciaStatus) {
            return $status->value;
        }

        return is_string($status) ? $status : null;
    }
}
