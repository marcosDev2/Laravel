<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\OperacaoPadrao;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OperacaoPadraoRepository
{
    public function create(array $data): OperacaoPadrao
    {
        return DB::transaction(fn () => OperacaoPadrao::create($data));
    }

    public function findByUuid(string $uuid): ?OperacaoPadrao
    {
        return OperacaoPadrao::query()->where('uuid', $uuid)->first();
    }

    public function paginate(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $pessoaUuid = trim((string) ($params['pessoa_uuid'] ?? ''));
        $search = trim((string) ($params['search'] ?? ''));

        return OperacaoPadrao::query()
            ->with([
                'empresas' => function ($query) use ($pessoaUuid) {
                    $query->with(['empresa.pessoa', 'historico'])
                        ->when(
                            $pessoaUuid !== '',
                            fn ($subQuery) => $subQuery->whereHas(
                                'empresa',
                                fn ($empresaQuery) => $empresaQuery->where('pessoa_uuid', $pessoaUuid)
                            )
                        );
                },
            ])
            ->when(
                $search !== '',
                fn ($query) => $query->where('descricao', 'ilike', "%{$search}%")
            )
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function listAll(): Collection
    {
        return OperacaoPadrao::query()
            ->with(['empresas.empresa.pessoa', 'empresas.historico'])
            ->orderByDesc('created_at')
            ->get();
    }

    public function updateByUuid(string $uuid, array $data): ?OperacaoPadrao
    {
        $model = $this->findByUuid($uuid);
        if ($model) {
            $model->fill($data);
            $model->save();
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
}
