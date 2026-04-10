<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\Pipeline\Pipeline;
use App\Models\Comercial\Pipeline\PipelineDocumentoTipo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PipelineDocumentoTipoRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = PipelineDocumentoTipo::query();

        if (!empty($params['nome'])) {
            $nome = trim((string) $params['nome']);
            if ($nome !== '') {
                $query->where('nome', 'ilike', '%' . $nome . '%');
            }
        }

        $ativoFilter = $this->normalizeBooleanFilter($params['ativo'] ?? null);
        if ($ativoFilter === true || $ativoFilter === false) {
            $query->where('ativo', $ativoFilter);
        }

        $somenteTransportadora = $this->normalizeBooleanFilter($params['somente_transportadora'] ?? null);
        if ($somenteTransportadora === true || $somenteTransportadora === false) {
            $query->where('somente_transportadora', $somenteTransportadora);
        }

        return $query
            ->orderBy('ordem')
            ->orderBy('nome')
            ->orderBy('uuid')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): PipelineDocumentoTipo
    {
        return PipelineDocumentoTipo::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findActiveByUuidOrFail(string $uuid): PipelineDocumentoTipo
    {
        return PipelineDocumentoTipo::query()
            ->where('uuid', $uuid)
            ->where('ativo', true)
            ->firstOrFail();
    }

    public function activeExists(string $uuid): bool
    {
        return PipelineDocumentoTipo::query()
            ->where('uuid', $uuid)
            ->where('ativo', true)
            ->exists();
    }

    public function existsByNome(string $nome, ?string $ignoreUuid = null): bool
    {
        return PipelineDocumentoTipo::query()
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }

    public function create(array $data): PipelineDocumentoTipo
    {
        return PipelineDocumentoTipo::query()->create($data);
    }

    public function update(PipelineDocumentoTipo $tipo, array $data): PipelineDocumentoTipo
    {
        $tipo->fill($data);
        $tipo->save();

        return $tipo->refresh();
    }

    public function delete(PipelineDocumentoTipo $tipo): void
    {
        $tipo->delete();
    }

    public function insertIntoActiveOrder(PipelineDocumentoTipo $tipo, int $desiredOrder): PipelineDocumentoTipo
    {
        $orderedActive = $this->listActiveOrderedForUpdate($tipo->uuid);
        $orderedActive = $this->insertAtDesiredPosition($orderedActive, $tipo, $desiredOrder);

        $this->syncActiveOrder($orderedActive);

        return $tipo->refresh();
    }

    public function compactActiveOrder(): void
    {
        $this->syncActiveOrder($this->listActiveOrderedForUpdate());
    }

    /**
     * @return Collection<int, PipelineDocumentoTipo>
     */
    public function listApplicableForPipeline(Pipeline $pipeline): Collection
    {
        return PipelineDocumentoTipo::query()
            ->withTrashed()
            ->where(function ($query) use ($pipeline) {
                $query
                    ->where(function ($activeQuery) use ($pipeline) {
                        $activeQuery->whereNull('deleted_at')
                            ->where('ativo', true)
                            ->when(
                                !$pipeline->pessoa?->transportadora,
                                fn ($innerQuery) => $innerQuery->where('somente_transportadora', false)
                            );
                    })
                    ->orWhereHas('documentos', fn ($documentosQuery) => $documentosQuery->where('pipeline_uuid', $pipeline->uuid));
            })
            ->orderBy('ordem')
            ->orderBy('nome')
            ->orderBy('uuid')
            ->get();
    }

    /**
     * @return Collection<int, PipelineDocumentoTipo>
     */
    private function listActiveOrderedForUpdate(?string $ignoreUuid = null): Collection
    {
        return PipelineDocumentoTipo::query()
            ->where('ativo', true)
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->orderBy('ordem')
            ->orderBy('nome')
            ->orderBy('uuid')
            ->lockForUpdate()
            ->get()
            ->values();
    }

    /**
     * @param Collection<int, PipelineDocumentoTipo> $orderedActive
     * @return Collection<int, PipelineDocumentoTipo>
     */
    private function insertAtDesiredPosition(
        Collection $orderedActive,
        PipelineDocumentoTipo $tipo,
        int $desiredOrder
    ): Collection {
        $orderedActive = $orderedActive->values();

        $position = max(1, min($desiredOrder, $orderedActive->count() + 1)) - 1;
        $orderedActive->splice($position, 0, [$tipo]);

        return $orderedActive->values();
    }

    /**
     * @param Collection<int, PipelineDocumentoTipo> $orderedActive
     */
    private function syncActiveOrder(Collection $orderedActive): void
    {
        $orderedActive
            ->values()
            ->each(function (PipelineDocumentoTipo $tipo, int $index): void {
                $newOrder = $index + 1;

                if ((int) $tipo->ordem === $newOrder && $tipo->exists) {
                    return;
                }

                $tipo->ordem = $newOrder;
                $tipo->save();
            });
    }

    private function normalizeBooleanFilter($raw): ?bool
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_bool($raw)) {
            return $raw;
        }

        $value = strtolower((string) $raw);
        if (in_array($value, ['1', 'true', 'ativo', 'yes'], true)) {
            return true;
        }

        if (in_array($value, ['0', 'false', 'inativo', 'no'], true)) {
            return false;
        }

        return null;
    }
}
