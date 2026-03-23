<?php

namespace App\Actions\Comercial\TabelaDeApoio\PlanoPagamento;

use App\Repositories\Comercial\PlanoPagamentoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatePlanoPagamentoAction
{
    public function __construct(private readonly PlanoPagamentoRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        if ($this->repository->existsByNome($data['nome'])) {
            throw new DomainException('Já existe um plano de pagamento com este nome.');
        }

        $payload = [
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
            'parcela_quantidade' => (int) $data['parcela_quantidade'],
            'parcela_prazo' => (int) $data['parcela_prazo'],
        ];

        $planoPagamento = DB::transaction(fn () => $this->repository->create($payload));

        return ['data' => $planoPagamento];
    }
}
