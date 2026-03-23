<?php

namespace App\Actions\Comercial\TabelaDeApoio\PlanoPagamento;

use App\Repositories\Comercial\PlanoPagamentoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdatePlanoPagamentoAction
{
    public function __construct(private readonly PlanoPagamentoRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $planoPagamento = $this->repository->findByUuidOrFail($uuid);

        if ($this->repository->existsByNome($data['nome'], $planoPagamento->uuid)) {
            throw new DomainException('Já existe um plano de pagamento com este nome.');
        }

        $payload = [
            'nome' => $data['nome'],
            'parcela_quantidade' => (int) $data['parcela_quantidade'],
            'parcela_prazo' => (int) $data['parcela_prazo'],
        ];

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        $planoPagamento = DB::transaction(fn () => $this->repository->update($planoPagamento, $payload));

        return ['data' => $planoPagamento];
    }
}
