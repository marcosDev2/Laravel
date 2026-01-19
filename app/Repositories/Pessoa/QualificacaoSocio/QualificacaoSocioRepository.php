<?php
namespace App\Repositories\Pessoa\QualificacaoSocio;

use App\Models\Pessoa\QualificacaoSocio;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class QualificacaoSocioRepository
{
  public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
  {
    return QualificacaoSocio::query()
      ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%"))
      ->orderBy('nome')
      ->paginate($perPage);
  }

  public function ativos(): \Illuminate\Support\Collection
  {
    return QualificacaoSocio::query()
      ->where('ativo', true)
      ->orderBy('nome')
      ->get(['uuid', 'nome']);
  }

  public function findByUuidOrFail(string $uuid): QualificacaoSocio
  {
    return QualificacaoSocio::where('uuid', $uuid)->firstOrFail();
  }

  public function existsByNome(string $nome, ?int $ignoreId = null): bool
  {
    return QualificacaoSocio::query()
      ->whereRaw('lower(nome) = lower(?)', [$nome])
      ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
      ->exists();
  }

  public function create(array $data): QualificacaoSocio
  {
    return QualificacaoSocio::query()->create($data);
  }

  public function update(QualificacaoSocio $item, array $data): QualificacaoSocio
  {
    $item->fill($data);
    $item->save();
    return $item->refresh();
  }

  public function delete(QualificacaoSocio $item): void
  {
    $item->delete();
  }
}
