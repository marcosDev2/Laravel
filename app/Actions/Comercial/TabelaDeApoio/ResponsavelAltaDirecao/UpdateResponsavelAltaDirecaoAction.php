<?php

namespace App\Actions\Comercial\TabelaDeApoio\ResponsavelAltaDirecao;

use App\Repositories\Comercial\ResponsavelAltaDirecaoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateResponsavelAltaDirecaoAction
{
    public function __construct(private readonly ResponsavelAltaDirecaoRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $responsavelAltaDirecao = $this->repository->findByUuidOrFail($uuid);

        if ($this->repository->existsByNome($data['nome'], $responsavelAltaDirecao->uuid)) {
            throw new DomainException('Já existe um responsável da alta direção com este nome.');
        }

        $payload = [
            'nome' => $data['nome'],
            'telefone' => $data['telefone'] ?? null,
            'email' => $data['email'],
        ];

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        $responsavelAltaDirecao = DB::transaction(
            fn () => $this->repository->update($responsavelAltaDirecao, $payload)
        );

        return ['data' => $responsavelAltaDirecao];
    }
}
