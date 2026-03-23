<?php

namespace App\Actions\Comercial\TabelaDeApoio\CanalOrigem;

use App\Repositories\Comercial\CanalOrigemRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateCanalOrigemAction
{
    public function __construct(private readonly CanalOrigemRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $canalOrigem = $this->repository->findByUuidOrFail($uuid);

        if ($this->repository->existsByNome($data['nome'], $canalOrigem->uuid)) {
            throw new DomainException('Ja existe um canal de origem com este nome.');
        }

        $payload = [
            'nome' => $data['nome'],
        ];

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        $canalOrigem = DB::transaction(fn () => $this->repository->update($canalOrigem, $payload));

        return ['data' => $canalOrigem];
    }
}
