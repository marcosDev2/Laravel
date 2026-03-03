<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\TabelaDeApoio\TipoDocumento;
use Illuminate\Pagination\LengthAwarePaginator;

class TipoDocumentoRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = TipoDocumento::query();

        if (!empty($params['nome'])) {
            $nome = trim((string) $params['nome']);
            if ($nome !== '') {
                $query->where('nome', 'ilike', '%' . $nome . '%');
            }
        }

        if (!empty($params['sigla'])) {
            $sigla = trim((string) $params['sigla']);
            if ($sigla !== '') {
                $query->where('sigla', 'ilike', '%' . $sigla . '%');
            }
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): TipoDocumento
    {
        return TipoDocumento::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): TipoDocumento
    {
        return TipoDocumento::create($data);
    }

    public function update(TipoDocumento $tipoDocumento, array $data): TipoDocumento
    {
        $tipoDocumento->update($data);

        return $tipoDocumento;
    }

    public function delete(TipoDocumento $tipoDocumento): void
    {
        $tipoDocumento->delete();
    }
}
