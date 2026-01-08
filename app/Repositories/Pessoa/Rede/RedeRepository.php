<?php
namespace App\Repositories\Pessoa\Rede;

use App\Models\Pessoa\RedePosto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RedeRepository
{
  public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
  {
    return RedePosto::query()
      ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%"))
      ->orderBy('nome')
      ->paginate($perPage);
  }

  public function findByUuidOrFail(string $uuid): RedePosto
  {
    return RedePosto::where('uuid', $uuid)->firstOrFail();
  }

  public function existsByNome(string $nome, ?int $ignoreId = null): bool
  {
    return RedePosto::query()
      ->whereRaw('lower(nome) = lower(?)', [$nome])
      ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
      ->exists();
  }

  public function create(array $data): RedePosto
  {
    return RedePosto::query()->create($data);
  }

  public function update(RedePosto $rede, array $data): RedePosto
  {
    $rede->fill($data);
    $rede->save();
    return $rede->refresh();
  }

  public function delete(RedePosto $rede): void
  {
    $rede->delete();
  }
}
