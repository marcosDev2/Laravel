<?php
namespace App\Repositories\Pessoa\Rede;

use App\Models\Pessoa\Rede;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RedeRepository
{
  public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
  {
    return Rede::query()
      ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%"))
      ->orderBy('nome')
      ->paginate($perPage);
  }

  public function ativos(): \Illuminate\Support\Collection
  {
    return Rede::query()
      ->where('ativo', true)
      ->orderBy('nome')
      ->get(['uuid', 'nome']);
  }

  public function findByUuidOrFail(string $uuid): Rede
  {
    return Rede::where('uuid', $uuid)->firstOrFail();
  }

  public function existsByNome(string $nome, ?int $ignoreId = null): bool
  {
    return Rede::query()
      ->whereRaw('lower(nome) = lower(?)', [$nome])
      ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
      ->exists();
  }

  public function create(array $data): Rede
  {
    return Rede::query()->create($data);
  }

  public function update(Rede $rede, array $data): Rede
  {
    $rede->fill($data);
    $rede->save();
    return $rede->refresh();
  }

  public function delete(Rede $rede): void
  {
    $rede->delete();
  }
}
