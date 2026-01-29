<?php

namespace App\Repositories\Controladoria\Financeiro;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnexo;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnotacao;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class FinanceiroFaturaRepository
{
    private const LIST_RELATIONS = [
        'empresa.pessoa',
        'pessoa',
        'historico',
    ];

    public function paginate(array $params = [], array $relations = self::LIST_RELATIONS): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = FinanceiroFatura::query()
            ->with($relations)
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
        $documento = $this->resolveDocumentoChave($fatura);

        $payload = array_merge([
            'documento' => $documento,
        ], $attributes);

        return FinanceiroFaturaAnexo::create($payload);
    }

    public function createAnotacao(FinanceiroFatura $fatura, array $attributes): FinanceiroFaturaAnotacao
    {
        $documento = $this->resolveDocumentoChave($fatura);

        $payload = array_merge([
            'documento' => $documento,
        ], $attributes);

        return FinanceiroFaturaAnotacao::create($payload);
    }

    public function findAnotacaoForFatura(FinanceiroFatura $fatura, string $anotacaoUuid): FinanceiroFaturaAnotacao
    {
        return FinanceiroFaturaAnotacao::query()
            ->where('uuid', $anotacaoUuid)
            ->where('documento', $this->resolveDocumentoChave($fatura))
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
            ->where('documento', $this->resolveDocumentoChave($fatura))
            ->firstOrFail();
    }

    public function deleteAnexo(FinanceiroFaturaAnexo $anexo): void
    {
        $anexo->delete();
    }

    private function withRelations(array $relations): Builder
    {
        if ($relations === []) {
            return FinanceiroFatura::query();
        }

        return FinanceiroFatura::query()->with($relations);
    }

    private function resolveDocumentoChave(FinanceiroFatura $fatura): string
    {
        $documento = trim((string) $fatura->documento);

        if ($documento === '') {
            throw new DomainException('Fatura sem documento não pode receber anexos/anotações.');
        }

        return $documento;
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
