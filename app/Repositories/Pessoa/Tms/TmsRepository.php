<?php
namespace App\Repositories\Pessoa\Tms;

use App\Models\Pessoa\Tms;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TmsRepository
{
  public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
  {
    return Tms::query()
      ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%"))
      ->orderBy('nome')
      ->paginate($perPage);
  }

  public function ativos(): \Illuminate\Support\Collection
  {
    return Tms::query()
      ->where('ativo', true)
      ->orderBy('nome')
      ->get(['uuid', 'nome']);
  }

  public function findByUuidOrFail(string $uuid): Tms
  {
    return Tms::where('uuid', $uuid)->firstOrFail();
  }

  public function existsByNome(string $nome, ?int $ignoreId = null): bool
  {
    return Tms::query()
      ->whereRaw('lower(nome) = lower(?)', [$nome])
      ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
      ->exists();
  }

  public function create(array $data): Tms
  {
    return Tms::query()->create($data);
  }

  public function update(Tms $item, array $data): Tms
  {
    $item->fill($data);
    $item->save();
    return $item->refresh();
  }

  public function delete(Tms $item): void
  {
    $item->delete();
  }
}
