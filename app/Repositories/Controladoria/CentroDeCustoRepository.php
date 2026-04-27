<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\CentroDeCusto;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CentroDeCustoRepository
{
    public function create(array $data): CentroDeCusto
    {
        return DB::transaction(function () use ($data) {
            return CentroDeCusto::create($data);
        });
    }

    public function findByUuid(string $uuid): ?CentroDeCusto
    {
        return CentroDeCusto::query()->where('uuid', $uuid)->first();
    }

    public function listAll(): Collection
    {
        return CentroDeCusto::query()->orderByDesc('created_at')->get();
    }

    public function paginate(array $uuidPessoas = [], int $perPage = 15): LengthAwarePaginator
    {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);

        return CentroDeCusto::query()
            ->with(['empresaCentroDeCustos.empresa.pessoa'])
            ->when(
                $uuidPessoas !== [],
                fn ($query) => $query->whereRaw(
                    $this->matchingUuidPessoasSql((new CentroDeCusto())->getTable(), $uuidPessoas),
                    [...$uuidPessoas, count($uuidPessoas)]
                )
            )
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function updateByUuid(string $uuid, array $data): ?CentroDeCusto
    {
        $model = $this->findByUuid($uuid);
        if ($model) {
            $model->update($data);
        }
        return $model;
    }

    public function deleteByUuid(string $uuid): void
    {
        $model = $this->findByUuid($uuid);
        if ($model) {
            $model->delete();
        }
    }

    /**
     * @param  array<int, string>  $uuidPessoas
     */
    public function supportsAllUuidPessoas(string $centroDeCustoUuid, array $uuidPessoas): bool
    {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);
        if ($uuidPessoas === []) {
            return true;
        }

        $bindings = array_merge([$centroDeCustoUuid], $uuidPessoas);

        return DB::table('controladoria.empresa_centro_de_custo')
            ->whereRaw(
                'centro_de_custo_uuid = ? and ativo = true and uuid_pessoa in (' . implode(', ', array_fill(0, count($uuidPessoas), '?')) . ')',
                $bindings
            )
            ->selectRaw('count(distinct uuid_pessoa) as total')
            ->value('total') === count($uuidPessoas);
    }

    /**
     * @param  array<int, string>  $uuidPessoas
     */
    private function matchingUuidPessoasSql(string $centroTable, array $uuidPessoas): string
    {
        return '(select count(distinct ecc.uuid_pessoa)
            from controladoria.empresa_centro_de_custo ecc
            where ecc.centro_de_custo_uuid = ' . $centroTable . '.uuid
              and ecc.ativo = true
              and ecc.uuid_pessoa in (' . implode(', ', array_fill(0, count($uuidPessoas), '?')) . ')
        ) = ?';
    }

    /**
     * @param  array<int, string>|null  $uuidPessoas
     * @return array<int, string>
     */
    private function normalizeUuidPessoas(?array $uuidPessoas): array
    {
        return array_values(array_unique(array_filter(
            (array) $uuidPessoas,
            static fn ($uuid): bool => is_string($uuid) && trim($uuid) !== ''
        )));
    }
}
