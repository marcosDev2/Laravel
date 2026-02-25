<?php

namespace App\Repositories\Autorizacao;

use App\Models\Autorizacao\PermissaoDesign;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PermissaoDesignRepository
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $slug = $filters['slug'] ?? null;
        $modulo = $filters['modulo'] ?? null;

        return PermissaoDesign::query()
            ->when($slug, fn($query) => $query->where('slug', 'ilike', "%{$slug}%"))
            ->when($modulo, fn($query) => $query->where('modulo', $modulo))
            ->orderBy('modulo')
            ->orderBy('slug')
            ->paginate($perPage);
    }

    public function findByIdOrFail(string $id): PermissaoDesign
    {
        return PermissaoDesign::where('uuid', $id)->firstOrFail();
    }
}
