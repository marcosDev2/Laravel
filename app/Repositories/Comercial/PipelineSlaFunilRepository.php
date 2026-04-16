<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\Pipeline\PipelineSlaFunil;
use Illuminate\Support\Collection;

class PipelineSlaFunilRepository
{
    /**
     * @return Collection<int, PipelineSlaFunil>
     */
    public function all(): Collection
    {
        return PipelineSlaFunil::query()
            ->orderBy('funil')
            ->get();
    }

    public function findByUuidOrFail(string $uuid): PipelineSlaFunil
    {
        return PipelineSlaFunil::query()
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function existsByFunil(int $funil, ?string $ignoreUuid = null): bool
    {
        return PipelineSlaFunil::query()
            ->where('funil', $funil)
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }

    public function create(array $data): PipelineSlaFunil
    {
        return PipelineSlaFunil::query()->create($data);
    }

    public function update(PipelineSlaFunil $pipelineSlaFunil, array $data): PipelineSlaFunil
    {
        $pipelineSlaFunil->fill($data);
        $pipelineSlaFunil->save();

        return $pipelineSlaFunil->refresh();
    }
}
