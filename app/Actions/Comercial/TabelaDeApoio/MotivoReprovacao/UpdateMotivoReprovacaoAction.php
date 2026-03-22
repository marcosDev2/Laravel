<?php

namespace App\Actions\Comercial\TabelaDeApoio\MotivoReprovacao;

use App\Repositories\Comercial\MotivoReprovacaoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateMotivoReprovacaoAction
{
    public function __construct(private readonly MotivoReprovacaoRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $motivoReprovacao = $this->repository->findByUuidOrFail($uuid);

        if ($this->repository->existsByNome($data['nome'], $motivoReprovacao->uuid)) {
            throw new DomainException('Ja existe um motivo de reprovacao com este nome.');
        }

        $payload = [
            'nome' => $data['nome'],
        ];

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        $motivoReprovacao = DB::transaction(
            fn () => $this->repository->update($motivoReprovacao, $payload)
        );

        return ['data' => $motivoReprovacao];
    }
}
