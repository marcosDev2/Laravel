<?php

namespace App\Repositories\Controladoria\Financeiro;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnexo;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnotacao;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\MovimentacaoAdiantamento;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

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
            ->latest('created_at');

        $tipoValores = $this->normalizeTipoFiltro($params['tipo'] ?? null);
        if ($tipoValores !== []) {
            $query->whereIn('tipo', $tipoValores);
        }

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
            ->withSum('movimentacoesAdiantamentoOrigem as total_movimentado', 'valor')
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('adiantamento', true)
            ->whereNotNull('data_baixa')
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
        $totalBaixado = round((float) ($adiantamento->valor_baixa ?? 0), 2);

        if ($totalBaixado <= 0) {
            return 0.0;
        }

        $totalMovimentado = round(
            (float) $adiantamento->movimentacoesAdiantamentoOrigem()->sum('valor'),
            2
        );

        return round(max(0, $totalBaixado - $totalMovimentado), 2);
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
}
