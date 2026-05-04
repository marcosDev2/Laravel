<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\TabelaDeApoio\TipoDocumentoLiberado;
use Illuminate\Pagination\LengthAwarePaginator;

class TipoDocumentoLiberadoRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = TipoDocumentoLiberado::query()->with('tipoDocumento');

        if (! empty($params['tipo_documento_uuid'])) {
            $query->where('tipo_documento_uuid', (string) $params['tipo_documento_uuid']);
        }

        if (! empty($params['nome'])) {
            $nome = trim((string) $params['nome']);

            if ($nome !== '') {
                $query->whereHas('tipoDocumento', function ($builder) use ($nome): void {
                    $builder->where('nome', 'ilike', '%'.$nome.'%');
                });
            }
        }

        if (! empty($params['sigla'])) {
            $sigla = trim((string) $params['sigla']);

            if ($sigla !== '') {
                $query->whereHas('tipoDocumento', function ($builder) use ($sigla): void {
                    $builder->where('sigla', 'ilike', '%'.$sigla.'%');
                });
            }
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): TipoDocumentoLiberado
    {
        return TipoDocumentoLiberado::query()
            ->with('tipoDocumento')
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function existsByTipoDocumentoUuid(string $tipoDocumentoUuid): bool
    {
        return TipoDocumentoLiberado::query()
            ->where('tipo_documento_uuid', $tipoDocumentoUuid)
            ->exists();
    }

    public function create(array $data): TipoDocumentoLiberado
    {
        return TipoDocumentoLiberado::query()
            ->create($data)
            ->load('tipoDocumento');
    }

    public function update(TipoDocumentoLiberado $tipoDocumentoLiberado, array $data): TipoDocumentoLiberado
    {
        $tipoDocumentoLiberado->update($data);

        return $tipoDocumentoLiberado->fresh('tipoDocumento');
    }

    public function delete(TipoDocumentoLiberado $tipoDocumentoLiberado): void
    {
        $tipoDocumentoLiberado->delete();
    }
}
