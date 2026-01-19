<?php
namespace App\Repositories\Pessoa\GrupoEmpresarial;

use App\Models\Pessoa\GrupoEmpresarial;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GrupoEmpresarialRepository
{
  public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
  {
    return GrupoEmpresarial::query()
      ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%"))
      ->orderBy('nome')
      ->paginate($perPage);
  }

  public function ativos(): \Illuminate\Support\Collection
  {
    return GrupoEmpresarial::query()
      ->where('ativo', true)
      ->orderBy('nome')
      ->get(['uuid', 'nome']);
  }

  public function findByUuidOrFail(string $uuid): GrupoEmpresarial
  {
    return GrupoEmpresarial::where('uuid', $uuid)->firstOrFail();
  }

  public function existsByNome(string $nome, ?int $ignoreId = null): bool
  {
    return GrupoEmpresarial::query()
      ->whereRaw('lower(nome) = lower(?)', [$nome])
      ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
      ->exists();
  }

  public function create(array $data): GrupoEmpresarial
  {
    return GrupoEmpresarial::query()->create($data);
  }

  public function update(GrupoEmpresarial $item, array $data): GrupoEmpresarial
  {
    $item->fill($data);
    $item->save();
    return $item->refresh();
  }

  public function delete(GrupoEmpresarial $item): void
  {
    $item->delete();
  }
}
