<?php

namespace App\Actions\Comercial\TabelaDeApoio\ConsultorVenda;

use App\Repositories\Comercial\ConsultorVendaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateConsultorVendaAction
{
    public function __construct(private readonly ConsultorVendaRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        if ($this->repository->existsByNome($data['nome'])) {
            throw new DomainException('Já existe um consultor de venda com este nome.');
        }

        $payload = [
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
            'telefone' => $data['telefone'] ?? null,
            'email' => $data['email'] ?? null,
        ];

        $consultorVenda = DB::transaction(fn () => $this->repository->create($payload));

        return ['data' => $consultorVenda];
    }
}
