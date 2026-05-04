<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\SocioDocumento;
use Illuminate\Support\Collection;

class SocioDocumentoRepository
{
    public function findActiveBySocioPessoaUuid(string $socioPessoaUuid): Collection
    {
        return SocioDocumento::query()
            ->with(['socio.pessoa', 'usuario'])
            ->where('socio_pessoa_uuid', $socioPessoaUuid)
            ->orderBy('created_at')
            ->get();
    }

    public function findActiveBySocioPessoaUuidAndTipo(string $socioPessoaUuid, string $tipo): ?SocioDocumento
    {
        return SocioDocumento::query()
            ->where('socio_pessoa_uuid', $socioPessoaUuid)
            ->where('tipo', $tipo)
            ->first();
    }

    public function findActiveBySocioPessoaUuidAndDocumentoUuidOrFail(string $socioPessoaUuid, string $documentoUuid): SocioDocumento
    {
        return SocioDocumento::query()
            ->where('socio_pessoa_uuid', $socioPessoaUuid)
            ->where('uuid', $documentoUuid)
            ->firstOrFail();
    }

    public function create(array $data): SocioDocumento
    {
        return SocioDocumento::query()->create($data);
    }

    public function delete(SocioDocumento $documento): void
    {
        $documento->delete();
    }
}
