<?php

namespace App\Actions\Comercial\TabelaDeApoio\MotivoReprovacao;

use App\Repositories\Comercial\MotivoReprovacaoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateMotivoReprovacaoAction
{
    public function __construct(private readonly MotivoReprovacaoRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        if ($this->repository->existsByNome($data['nome'])) {
            throw new DomainException('Ja existe um motivo de reprovacao com este nome.');
        }

        $payload = [
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
        ];

        $motivoReprovacao = DB::transaction(fn () => $this->repository->create($payload));

        return ['data' => $motivoReprovacao];
    }
}
