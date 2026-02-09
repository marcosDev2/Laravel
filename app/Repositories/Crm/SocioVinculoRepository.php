<?php

namespace App\Repositories\Crm;

use App\Models\Crm\SocioVinculo;
use Illuminate\Database\Eloquent\Collection;

class SocioVinculoRepository
{
    public function findBySocioUuid(string $socioUuid): Collection
    {
        return SocioVinculo::where('socio_uuid', $socioUuid)->get();
    }

    public function findByEmpresaUuid(string $empresaUuid): Collection
    {
        return SocioVinculo::where('empresa_uuid', $empresaUuid)->get();
    }

    public function findByUuid(string $uuid): ?SocioVinculo
    {
        return SocioVinculo::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): SocioVinculo
    {
        return SocioVinculo::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): SocioVinculo
    {
        return SocioVinculo::query()->create($data);
    }

    public function update(SocioVinculo $socioVinculo, array $data): SocioVinculo
    {
        $socioVinculo->fill($data);
        $socioVinculo->save();
        return $socioVinculo->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): SocioVinculo
    {
        return SocioVinculo::query()->updateOrCreate($attributes, $values);
    }

    public function delete(SocioVinculo $socioVinculo): void
    {
        $socioVinculo->delete();
    }

    public function deleteBySocioUuid(string $socioUuid): bool
    {
        $vinculos = SocioVinculo::query()
            ->where('socio_uuid', $socioUuid)
            ->get();

        $vinculos->each->delete();

        return $vinculos->isNotEmpty();
    }

    public function deleteByEmpresaUuid(string $empresaUuid): bool
    {
        $vinculos = SocioVinculo::query()
            ->where('empresa_uuid', $empresaUuid)
            ->get();

        $vinculos->each->delete();

        return $vinculos->isNotEmpty();
    }
}
