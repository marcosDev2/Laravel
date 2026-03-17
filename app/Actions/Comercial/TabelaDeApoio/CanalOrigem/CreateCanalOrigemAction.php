<?php

namespace App\Actions\Comercial\TabelaDeApoio\CanalOrigem;

use App\Repositories\Comercial\CanalOrigemRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCanalOrigemAction
{
    public function __construct(private readonly CanalOrigemRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        if ($this->repository->existsByNome($data['nome'])) {
            throw new DomainException('Ja existe um canal de origem com este nome.');
        }

        $payload = [
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
        ];

        $canalOrigem = DB::transaction(fn () => $this->repository->create($payload));

        return ['data' => $canalOrigem];
    }
}
