<?php

namespace App\Repositories\Controladoria\Financeiro;

use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnexo;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnotacao;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\MovimentacaoAdiantamento;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class FinanceiroFaturaRepository
{
    private const LIST_RELATIONS = [
        'empresa.pessoa',
        'pessoa',
        'historico',
        'statusPersonalizado',
    ];

    public function paginate(array $params = [], array $relations = self::LIST_RELATIONS): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = FinanceiroFatura::query()
            ->with($relations)
            ->withCount(['anexos', 'anotacoes'])
            ->orderByDesc('serial')
            ->latest('created_at');

        $tipoValores = $this->normalizeTipoFiltro($params['tipo'] ?? null);
        if ($tipoValores !== []) {
            $query->whereIn('tipo', $tipoValores);
        }

        $this->applyStatusFiltro($query, $params['status'] ?? null);
        $this->applyStatusPersonalizadoFiltro(
            $query,
            $params['status_personalizado']
                ?? $params['status_personalizado_uuid']
                ?? $params['status_fatura_personalizado_uuid']
                ?? null
        );
        if (!empty($params['uuid_pessoa'])) {
            $query->where('uuid_pessoa', $params['uuid_pessoa']);
        }
        $this->applyPessoaFiltro($query, $params['pessoa'] ?? null, $params['pessoa_uuid'] ?? null);
        $this->applyNumeroFaturaFiltro(
            $query,
            $params['numero_fatura'] ?? $params['serial'] ?? null
        );
        $this->applyValorFiltro($query, $params);
        $this->applyDateFiltro(
            $query,
            'vencimento',
            $params['data_vencimento'] ?? null,
            $params['data_vencimento_inicio'] ?? null,
            $params['data_vencimento_fim'] ?? null
        );
        $this->applyDateFiltro(
            $query,
            'emissao',
            $params['data_emissao'] ?? null,
            $params['data_emissao_inicio'] ?? null,
            $params['data_emissao_fim'] ?? null
        );

        return $query->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid, array $relations = []): FinanceiroFatura
    {
        return $this->withRelations($relations)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findByDocumentoOrFail(string $documento, array $relations = []): FinanceiroFatura
    {
        $documento = trim($documento);

        return $this->withRelations($relations)
            ->where('documento', $documento)
            ->firstOrFail();
    }

    public function findByParcelamentoSerialOrFail(int $parcelamentoSerial, array $relations = []): FinanceiroFatura
    {
        return $this->withRelations($relations)
            ->where('parcelamento_serial', $parcelamentoSerial)
            ->orderBy('numero_parcela')
            ->firstOrFail();
    }

    public function findByUuidsForUpdate(array $uuids): Collection
    {
        return FinanceiroFatura::query()
            ->whereIn('uuid', $uuids)
            ->lockForUpdate()
            ->get();
    }

    /**
     * @param  array<int, string>  $uuids
     * @return array<string, int>
     */
    public function getSerialsByUuids(array $uuids): array
    {
        $uuids = array_values(array_unique(array_filter(
            $uuids,
            static fn ($uuid) => is_string($uuid) && trim($uuid) !== ''
        )));

        if ($uuids === []) {
            return [];
        }

        $rows = FinanceiroFatura::query()
            ->select(['uuid', 'serial'])
            ->whereIn('uuid', $uuids)
            ->whereNotNull('serial')
            ->get();

        $result = [];

        foreach ($rows as $row) {
            if (!is_string($row->uuid) || trim($row->uuid) === '') {
                continue;
            }

            if (!is_numeric($row->serial)) {
                continue;
            }

            $result[strtolower($row->uuid)] = (int) $row->serial;
        }

        return $result;
    }

    public function reserveParcelamentoSerial(): int
    {
        $result = DB::selectOne("SELECT nextval('controladoria.financeiro_fatura_parcelamento_serial_seq') AS serial");

        if (! $result || ! isset($result->serial)) {
            throw new DomainException('Não foi possível gerar o serial de parcelamento.');
        }

        return (int) $result->serial;
    }

    public function create(array $attributes): FinanceiroFatura
    {
        return FinanceiroFatura::create($attributes);
    }

    public function update(FinanceiroFatura $fatura, array $attributes): FinanceiroFatura
    {
        $fatura->update($attributes);

        return $fatura;
    }

    public function delete(FinanceiroFatura $fatura): void
    {
        $fatura->delete();
    }

    public function createAnexo(FinanceiroFatura $fatura, array $attributes): FinanceiroFaturaAnexo
    {
        $payload = array_merge([
            'parcelamento_serial' => $this->resolveParcelamentoSerial($fatura),
            'documento' => $fatura->documento ?: $fatura->uuid,
        ], $attributes);

        return FinanceiroFaturaAnexo::create($payload);
    }

    public function createAnotacao(FinanceiroFatura $fatura, array $attributes): FinanceiroFaturaAnotacao
    {
        $payload = array_merge([
            'parcelamento_serial' => $this->resolveParcelamentoSerial($fatura),
            'documento' => $fatura->documento ?: $fatura->uuid,
        ], $attributes);

        return FinanceiroFaturaAnotacao::create($payload);
    }

    public function findAnotacaoForFatura(FinanceiroFatura $fatura, string $anotacaoUuid): FinanceiroFaturaAnotacao
    {
        return FinanceiroFaturaAnotacao::query()
            ->where('uuid', $anotacaoUuid)
            ->where('parcelamento_serial', $this->resolveParcelamentoSerial($fatura))
            ->firstOrFail();
    }

    public function deleteAnotacao(FinanceiroFaturaAnotacao $anotacao): void
    {
        $anotacao->delete();
    }

    public function findAnexoForFatura(FinanceiroFatura $fatura, string $anexoUuid): FinanceiroFaturaAnexo
    {
        return FinanceiroFaturaAnexo::query()
            ->where('uuid', $anexoUuid)
            ->where('parcelamento_serial', $this->resolveParcelamentoSerial($fatura))
            ->firstOrFail();
    }

    public function deleteAnexo(FinanceiroFaturaAnexo $anexo): void
    {
        $anexo->delete();
    }

    public function listAdiantamentosByPessoaUuid(string $pessoaUuid): Collection
    {
        return FinanceiroFatura::query()
            ->with(['statusPersonalizado'])
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('adiantamento', true)
            ->where('valor_baixa', '>', 0)
            ->latest('created_at')
            ->get();
    }

    public function createMovimentacaoAdiantamento(array $attributes): MovimentacaoAdiantamento
    {
        return MovimentacaoAdiantamento::create($attributes);
    }

    public function getSaldoDisponivelAdiantamento(FinanceiroFatura $adiantamento): float
    {
        $valorAdiantamento = round((float) ($adiantamento->valor ?? 0), 2);

        if ($valorAdiantamento <= 0) {
            return 0.0;
        }

        $totalMovimentadoLiquido = round(
            (float) $adiantamento->movimentacoesAdiantamentoOrigem()->sum('valor'),
            2
        );

        $valorUtilizado = round(max(0, $totalMovimentadoLiquido), 2);

        return round(max(0, $valorAdiantamento - $valorUtilizado), 2);
    }

    public function getConsumoLiquidoAdiantamentoEntreFaturas(
        string $adiantamentoUuid,
        string $faturaBaixaUuid
    ): float {
        return round((float) MovimentacaoAdiantamento::query()
            ->where('financeiro_fatura_uuid', $adiantamentoUuid)
            ->where('financeiro_fatura_baixa_uuid', $faturaBaixaUuid)
            ->sum('valor'), 2);
    }

    public function getConsumosLiquidosPorFaturaBaixa(string $faturaBaixaUuid): Collection
    {
        return MovimentacaoAdiantamento::query()
            ->select('financeiro_fatura_uuid')
            ->selectRaw('SUM(valor) AS consumo_liquido')
            ->where('financeiro_fatura_baixa_uuid', $faturaBaixaUuid)
            ->groupBy('financeiro_fatura_uuid')
            ->havingRaw('SUM(valor) > 0')
            ->get();
    }

    public function findFaturaRemanescenteParcial(
        FinanceiroFatura $faturaBaixa,
        ?float $valorEsperado = null
    ): ?FinanceiroFatura {
        $query = FinanceiroFatura::query()
            ->where('uuid', '!=', $faturaBaixa->uuid)
            ->where('parcelamento_serial', $faturaBaixa->parcelamento_serial)
            ->where('empresa_uuid', $faturaBaixa->empresa_uuid)
            ->where('uuid_pessoa', $faturaBaixa->uuid_pessoa)
            ->where('pessoa_uuid', $faturaBaixa->pessoa_uuid)
            ->where('documento', $faturaBaixa->documento)
            ->where('numero_parcela', $faturaBaixa->numero_parcela)
            ->where('total_parcelas', $faturaBaixa->total_parcelas)
            ->where('status', \App\Enums\FaturaStatus::ABERTA->value)
            ->whereNull('data_baixa');

        if ($valorEsperado !== null) {
            $query->where('valor', round($valorEsperado, 2));
        }

        $marcador = sprintf('[REMANESCENTE_BAIXA_ORIGEM:%s]', (string) $faturaBaixa->uuid);

        $matchComMarcador = (clone $query)
            ->where('observacao', 'like', '%' . $marcador . '%')
            ->latest('created_at')
            ->first();

        if ($matchComMarcador !== null) {
            return $matchComMarcador;
        }

        return $query->latest('created_at')->first();
    }

    public function findFaturaFilhaPorOrigem(FinanceiroFatura $faturaPai): ?FinanceiroFatura
    {
        $marcador = sprintf('[REMANESCENTE_BAIXA_ORIGEM:%s]', (string) $faturaPai->uuid);

        return FinanceiroFatura::query()
            ->where('uuid', '!=', $faturaPai->uuid)
            ->whereRaw('LOWER(COALESCE(observacao, \'\')) LIKE ?', ['%' . strtolower($marcador) . '%'])
            ->latest('created_at')
            ->first();
    }

    /**
     * @param  array<int, string>  $pessoaUuids
     * @return array<string, int>
     */
    public function getAdiantamentoCountByPessoa(array $pessoaUuids): array
    {
        $pessoaUuids = array_values(array_unique(array_filter(
            $pessoaUuids,
            static fn ($uuid) => is_string($uuid) && trim($uuid) !== ''
        )));

        if ($pessoaUuids === []) {
            return [];
        }

        $rows = FinanceiroFatura::query()
            ->select('pessoa_uuid')
            ->selectRaw('COUNT(*) AS total')
            ->whereIn('pessoa_uuid', $pessoaUuids)
            ->where('adiantamento', true)
            ->groupBy('pessoa_uuid')
            ->get();

        $result = [];

        foreach ($rows as $row) {
            if (!is_string($row->pessoa_uuid) || trim($row->pessoa_uuid) === '') {
                continue;
            }

            $result[$row->pessoa_uuid] = (int) ($row->total ?? 0);
        }

        return $result;
    }

    private function withRelations(array $relations): Builder
    {
        if ($relations === []) {
            return FinanceiroFatura::query();
        }

        return FinanceiroFatura::query()->with($relations);
    }

    private function resolveParcelamentoSerial(FinanceiroFatura $fatura): int
    {
        $serial = (int) ($fatura->parcelamento_serial ?? 0);

        if ($serial <= 0) {
            throw new DomainException('Fatura sem serial de parcelamento não pode receber anexos/anotações.');
        }

        return $serial;
    }

    /**
     * @return array<int>
     */
    private function normalizeTipoFiltro(mixed $tipo): array
    {
        if (is_null($tipo)) {
            return [];
        }

        if (!is_array($tipo)) {
            $value = trim((string) $tipo);
            if ($value === '') {
                return [];
            }

            $tipo = str_contains($value, ',')
                ? array_map('trim', explode(',', $value))
                : [$value];
        }

        $tipos = [];
        foreach ($tipo as $entry) {
            if ($entry === '' || $entry === null) {
                continue;
            }

            if (!is_numeric($entry)) {
                continue;
            }

            $tipos[] = (int) $entry;
        }

        return array_values(array_unique($tipos));
    }

    /**
     * @return array<int, string>
     */
    private function normalizeStatusFiltro(mixed $status): array
    {
        if ($status === null) {
            return [];
        }

        if (!is_array($status)) {
            $value = trim((string) $status);
            if ($value === '') {
                return [];
            }

            $status = str_contains($value, ',')
                ? array_map('trim', explode(',', $value))
                : [$value];
        }

        $normalized = [];
        foreach ($status as $entry) {
            if ($entry === null || $entry === '') {
                continue;
            }

            $value = strtoupper(trim((string) $entry));
            if ($value === '') {
                continue;
            }

            $normalized[] = $value;
        }

        return array_values(array_unique($normalized));
    }

    /**
     * @return array<int, string>
     */
    private function normalizeStringFiltro(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        if (!is_array($value)) {
            $entry = trim((string) $value);
            if ($entry === '') {
                return [];
            }

            $value = str_contains($entry, ',')
                ? array_map('trim', explode(',', $entry))
                : [$entry];
        }

        $normalized = [];
        foreach ($value as $entry) {
            if ($entry === null || $entry === '') {
                continue;
            }

            $entry = trim((string) $entry);
            if ($entry === '') {
                continue;
            }

            $normalized[] = $entry;
        }

        return array_values(array_unique($normalized));
    }

    /**
     * @return array<int, int>
     */
    private function normalizeIntFiltro(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        if (!is_array($value)) {
            $entry = trim((string) $value);
            if ($entry === '') {
                return [];
            }

            $value = str_contains($entry, ',')
                ? array_map('trim', explode(',', $entry))
                : [$entry];
        }

        $normalized = [];
        foreach ($value as $entry) {
            if ($entry === null || $entry === '') {
                continue;
            }

            if (!is_numeric($entry)) {
                continue;
            }

            $normalized[] = (int) $entry;
        }

        return array_values(array_unique($normalized));
    }

    private function normalizeValorFiltro(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (str_contains($raw, ',') && str_contains($raw, '.')) {
            $raw = str_replace('.', '', $raw);
            $raw = str_replace(',', '.', $raw);
        } elseif (str_contains($raw, ',')) {
            $raw = str_replace(',', '.', $raw);
        }

        if (!is_numeric($raw)) {
            return null;
        }

        return (float) $raw;
    }

    private function applyStatusFiltro(Builder $query, mixed $status): void
    {
        $statusValores = $this->normalizeStatusFiltro($status);
        if ($statusValores === []) {
            return;
        }

        $temVencida = in_array('V', $statusValores, true);
        $statusValores = array_values(array_diff($statusValores, ['V']));

        $query->where(function (Builder $subQuery) use ($statusValores, $temVencida) {
            if ($statusValores !== []) {
                $subQuery->whereIn('status', $statusValores);

                if ($temVencida) {
                    $subQuery->orWhere(function (Builder $sub) {
                        $sub->where('status', FaturaStatus::ABERTA->value)
                            ->whereDate('vencimento', '<', Carbon::today()->toDateString());
                    });
                }

                return;
            }

            if ($temVencida) {
                $subQuery->where(function (Builder $sub) {
                    $sub->where('status', FaturaStatus::ABERTA->value)
                        ->whereDate('vencimento', '<', Carbon::today()->toDateString());
                });
            }
        });
    }

    private function applyStatusPersonalizadoFiltro(Builder $query, mixed $statusPersonalizado): void
    {
        $values = $this->normalizeStringFiltro($statusPersonalizado);
        if ($values === []) {
            return;
        }

        $uuids = [];
        $labels = [];
        foreach ($values as $value) {
            if (Str::isUuid($value)) {
                $uuids[] = $value;
                continue;
            }

            $labels[] = $value;
        }

        $uuids = array_values(array_unique($uuids));
        $labels = array_values(array_unique($labels));

        if ($uuids !== [] && $labels !== []) {
            $query->where(function (Builder $subQuery) use ($uuids, $labels) {
                $subQuery->whereIn('status_fatura_personalizado_uuid', $uuids)
                    ->orWhereHas('statusPersonalizado', function (Builder $statusQuery) use ($labels) {
                        $statusQuery->where(function (Builder $labelQuery) use ($labels) {
                            foreach ($labels as $label) {
                                $labelQuery->orWhere('descricao', 'ilike', '%' . $label . '%');
                            }
                        });
                    });
            });

            return;
        }

        if ($uuids !== []) {
            $query->whereIn('status_fatura_personalizado_uuid', $uuids);
            return;
        }

        $query->whereHas('statusPersonalizado', function (Builder $statusQuery) use ($labels) {
            $statusQuery->where(function (Builder $labelQuery) use ($labels) {
                foreach ($labels as $label) {
                    $labelQuery->orWhere('descricao', 'ilike', '%' . $label . '%');
                }
            });
        });
    }

    private function applyPessoaFiltro(Builder $query, mixed $pessoa, mixed $pessoaUuid): void
    {
        $pessoaUuid = $pessoaUuid !== null ? trim((string) $pessoaUuid) : null;
        if ($pessoaUuid !== null && $pessoaUuid !== '') {
            $query->where('pessoa_uuid', $pessoaUuid);
            return;
        }

        if ($pessoa === null) {
            return;
        }

        $pessoaValor = trim((string) $pessoa);
        if ($pessoaValor === '') {
            return;
        }

        if (Str::isUuid($pessoaValor)) {
            $query->where('pessoa_uuid', $pessoaValor);
            return;
        }

        $like = '%' . $pessoaValor . '%';

        $query->where(function (Builder $subQuery) use ($like) {
            $subQuery->whereHas('pessoa', function (Builder $pessoaQuery) use ($like) {
                $pessoaQuery->where('nome', 'ilike', $like)
                    ->orWhere('razao_social', 'ilike', $like)
                    ->orWhere('nome_fantasia', 'ilike', $like);
            })->orWhereHas('empresa.pessoa', function (Builder $pessoaQuery) use ($like) {
                $pessoaQuery->where('nome', 'ilike', $like)
                    ->orWhere('razao_social', 'ilike', $like)
                    ->orWhere('nome_fantasia', 'ilike', $like);
            });
        });
    }

    private function applyNumeroFaturaFiltro(Builder $query, mixed $numeroFatura): void
    {
        $numeros = $this->normalizeIntFiltro($numeroFatura);
        if ($numeros === []) {
            return;
        }

        $query->whereIn('serial', $numeros);
    }

    private function applyValorFiltro(Builder $query, array $params): void
    {
        $valorMin = $this->normalizeValorFiltro($params['valor_min'] ?? $params['valor_inicio'] ?? null);
        $valorMax = $this->normalizeValorFiltro($params['valor_max'] ?? $params['valor_fim'] ?? null);
        $valor = $this->normalizeValorFiltro($params['valor'] ?? null);

        if ($valorMin !== null) {
            $query->where('valor', '>=', $valorMin);
        }

        if ($valorMax !== null) {
            $query->where('valor', '<=', $valorMax);
        }

        if ($valor !== null && $valorMin === null && $valorMax === null) {
            $query->where('valor', $valor);
        }
    }

    private function applyDateFiltro(
        Builder $query,
        string $column,
        ?string $data,
        ?string $dataInicio,
        ?string $dataFim
    ): void {
        $data = $data !== null ? trim((string) $data) : null;
        if ($data !== null && $data !== '') {
            $query->whereDate($column, $data);
            return;
        }

        $dataInicio = $dataInicio !== null ? trim((string) $dataInicio) : null;
        if ($dataInicio !== null && $dataInicio !== '') {
            $query->whereDate($column, '>=', $dataInicio);
        }

        $dataFim = $dataFim !== null ? trim((string) $dataFim) : null;
        if ($dataFim !== null && $dataFim !== '') {
            $query->whereDate($column, '<=', $dataFim);
        }
    }
}
