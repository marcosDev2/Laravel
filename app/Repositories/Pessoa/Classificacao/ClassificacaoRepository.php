<?php
namespace App\Repositories\Pessoa\Classificacao;

use App\Models\Pessoa\Classificacao;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ClassificacaoRepository
{
  public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
  {
    return Classificacao::query()
      ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%"))
      ->orderBy('nome')
      ->paginate($perPage);
  }

  public function ativos(): \Illuminate\Support\Collection
  {
    return Classificacao::query()
      ->where('ativo', true)
      ->orderBy('nome')
      ->get(['uuid', 'nome']);
  }

  public function findByUuidOrFail(string $uuid): Classificacao
  {
    return Classificacao::where('uuid', $uuid)->firstOrFail();
  }

  public function existsByNome(string $nome, ?int $ignoreId = null): bool
  {
    return Classificacao::query()
      ->whereRaw('lower(nome) = lower(?)', [$nome])
      ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
      ->exists();
  }

  public function create(array $data): Classificacao
  {
    return Classificacao::query()->create($data);
  }

  public function update(Classificacao $item, array $data): Classificacao
  {
    $item->fill($data);
    $item->save();
    return $item->refresh();
  }

  public function delete(Classificacao $item): void
  {
    $item->delete();
  }
}
