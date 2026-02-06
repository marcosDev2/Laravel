<?php

namespace App\Repositories\Crm;

use App\Models\Crm\EnquadramentoFiscal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EnquadramentoFiscalRepository
{
    public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
    {
        return EnquadramentoFiscal::query()
            ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%"))
            ->orderBy('nome')
            ->paginate($perPage);
    }

    public function ativos(): \Illuminate\Support\Collection
    {
        return EnquadramentoFiscal::query()
            ->where('ativo', true)
            ->orderBy('nome')
            ->get(['uuid', 'nome']);
    }

    public function findByUuidOrFail(string $uuid): EnquadramentoFiscal
    {
        return EnquadramentoFiscal::where('uuid', $uuid)->firstOrFail();
    }

    public function existsByNome(string $nome, ?int $ignoreId = null): bool
    {
        return EnquadramentoFiscal::query()
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function create(array $data): EnquadramentoFiscal
    {
        return EnquadramentoFiscal::query()->create($data);
    }

    public function update(EnquadramentoFiscal $enquadramentoFiscal, array $data): EnquadramentoFiscal
    {
        $enquadramentoFiscal->fill($data);
        $enquadramentoFiscal->save();
        return $enquadramentoFiscal->refresh();
    }

    public function delete(EnquadramentoFiscal $enquadramentoFiscal): void
    {
        $enquadramentoFiscal->delete();
    }
}
