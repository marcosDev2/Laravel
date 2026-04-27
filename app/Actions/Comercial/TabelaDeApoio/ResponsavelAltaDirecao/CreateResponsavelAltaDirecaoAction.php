<?php

namespace App\Actions\Comercial\TabelaDeApoio\ResponsavelAltaDirecao;

use App\Repositories\Comercial\ResponsavelAltaDirecaoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateResponsavelAltaDirecaoAction
{
    public function __construct(private readonly ResponsavelAltaDirecaoRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        if ($this->repository->existsByNome($data['nome'])) {
            throw new DomainException('Já existe um responsável da alta direção com este nome.');
        }

        $payload = [
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
            'telefone' => $data['telefone'] ?? null,
            'email' => $data['email'],
        ];

        $responsavelAltaDirecao = DB::transaction(fn () => $this->repository->create($payload));

        return ['data' => $responsavelAltaDirecao];
    }
}
