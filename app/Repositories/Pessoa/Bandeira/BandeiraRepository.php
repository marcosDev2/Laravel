<?php
namespace App\Repositories\Pessoa\Bandeira;

use App\Models\Pessoa\BandeiraPosto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BandeiraRepository
{
  public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
  {
    return BandeiraPosto::query()
      ->when($q, fn($query) => $query->where('nome_bandeira', 'ilike', "%{$q}%"))
      ->orderBy('nome_bandeira')
      ->paginate($perPage);
  }

  public function findOrFail(int $id): BandeiraPosto
  {
    return BandeiraPosto::query()->findOrFail($id);
  }

  public function existsByNome(string $nome, ?int $ignoreId = null): bool
  {
    return BandeiraPosto::query()
      ->whereRaw('lower(nome_bandeira) = lower(?)', [$nome])
      ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
      ->exists();
  }

  public function create(array $data): BandeiraPosto
  {
    return BandeiraPosto::query()->create($data);
  }

  public function update(BandeiraPosto $bandeira, array $data): BandeiraPosto
  {
    $bandeira->fill($data);
    $bandeira->save();
    return $bandeira->refresh();
  }

  public function delete(BandeiraPosto $bandeira): void
  {
    $bandeira->delete();
  }
}
