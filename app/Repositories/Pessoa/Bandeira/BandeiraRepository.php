<?php
namespace App\Repositories\Pessoa\Bandeira;

use App\Models\Pessoa\Bandeira;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BandeiraRepository
{
  public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
  {
    return Bandeira::query()
      ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%"))
      ->orderBy('nome')
      ->paginate($perPage);
  }

  public function ativos(): \Illuminate\Support\Collection
  {
    return Bandeira::query()
      ->where('ativo', true)
      ->orderBy('nome')
      ->get(['uuid', 'nome']);
  }

  public function findByUuidOrFail(string $uuid): Bandeira
  {
    return Bandeira::where('uuid', $uuid)->firstOrFail();
  }

  public function existsByNome(string $nome, ?int $ignoreId = null): bool
  {
    return Bandeira::query()
      ->whereRaw('lower(nome) = lower(?)', [$nome])
      ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
      ->exists();
  }

  public function create(array $data): Bandeira
  {
    return Bandeira::query()->create($data);
  }

  public function update(Bandeira $bandeira, array $data): Bandeira
  {
    $bandeira->fill($data);
    $bandeira->save();
    return $bandeira->refresh();
  }

  public function delete(Bandeira $bandeira): void
  {
    $bandeira->delete();
  }
}
