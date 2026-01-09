<?php
namespace App\Repositories\Pessoa\Classificacao;

use App\Models\Pessoa\ClassificacaoPosto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ClassificacaoRepository
{
  public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
  {
    return ClassificacaoPosto::query()
      ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%"))
      ->orderBy('nome')
      ->paginate($perPage);
  }

  public function findByUuidOrFail(string $uuid): ClassificacaoPosto
  {
    return ClassificacaoPosto::where('uuid', $uuid)->firstOrFail();
  }

  public function existsByNome(string $nome, ?int $ignoreId = null): bool
  {
    return ClassificacaoPosto::query()
      ->whereRaw('lower(nome) = lower(?)', [$nome])
      ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
      ->exists();
  }

  public function create(array $data): ClassificacaoPosto
  {
    return ClassificacaoPosto::query()->create($data);
  }

  public function update(ClassificacaoPosto $item, array $data): ClassificacaoPosto
  {
    $item->fill($data);
    $item->save();
    return $item->refresh();
  }

  public function delete(ClassificacaoPosto $item): void
  {
    $item->delete();
  }
}
