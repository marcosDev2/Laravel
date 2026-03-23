<?php

namespace App\Actions\Comercial\TabelaDeApoio\ConsultorVenda;

use App\Repositories\Comercial\ConsultorVendaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateConsultorVendaAction
{
    public function __construct(private readonly ConsultorVendaRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $consultorVenda = $this->repository->findByUuidOrFail($uuid);

        if ($this->repository->existsByNome($data['nome'], $consultorVenda->uuid)) {
            throw new DomainException('Já existe um consultor de venda com este nome.');
        }

        $payload = [
            'nome' => $data['nome'],
            'telefone' => $data['telefone'] ?? null,
            'email' => $data['email'] ?? null,
        ];

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        $consultorVenda = DB::transaction(fn () => $this->repository->update($consultorVenda, $payload));

        return ['data' => $consultorVenda];
    }
}
