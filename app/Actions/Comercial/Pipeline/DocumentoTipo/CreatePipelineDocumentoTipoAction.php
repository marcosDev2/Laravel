<?php

namespace App\Actions\Comercial\Pipeline\DocumentoTipo;

use App\Repositories\Comercial\PipelineDocumentoTipoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatePipelineDocumentoTipoAction
{
    public function __construct(private readonly PipelineDocumentoTipoRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        if ($this->repository->existsByNome($data['nome'])) {
            throw new DomainException('Ja existe um tipo de documento com este nome.');
        }

        $payload = [
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'nome' => $data['nome'],
            'somente_transportadora' => (bool) ($data['somente_transportadora'] ?? false),
            'ordem' => (int) $data['ordem'],
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
        ];

        $tipo = DB::transaction(function () use ($payload) {
            $tipo = $this->repository->create($payload);

            if (! $tipo->ativo) {
                return $tipo;
            }

            return $this->repository->insertIntoActiveOrder($tipo, (int) $payload['ordem']);
        });

        return ['data' => $tipo];
    }
}
