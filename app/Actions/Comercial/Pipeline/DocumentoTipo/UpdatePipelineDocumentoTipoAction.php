<?php

namespace App\Actions\Comercial\Pipeline\DocumentoTipo;

use App\Repositories\Comercial\PipelineDocumentoTipoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdatePipelineDocumentoTipoAction
{
    public function __construct(private readonly PipelineDocumentoTipoRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $tipo = $this->repository->findByUuidOrFail($uuid);

        if ($this->repository->existsByNome($data['nome'], $tipo->uuid)) {
            throw new DomainException('Ja existe um tipo de documento com este nome.');
        }

        $payload = [
            'nome' => $data['nome'],
            'somente_transportadora' => (bool) ($data['somente_transportadora'] ?? false),
            'ordem' => (int) $data['ordem'],
        ];

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        $tipo = DB::transaction(fn () => $this->repository->update($tipo, $payload));

        return ['data' => $tipo];
    }
}
