<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use App\Repositories\Controladoria\Financeiro\PrevisaoDespesaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class DeletePrevisaoDespesaAction
{
    public function __construct(private readonly PrevisaoDespesaRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        DB::transaction(function () use ($uuid): void {
            $previsao = $this->repository->findByUuidForUpdateOrFail($uuid);

            if ($this->repository->hasCompetenciaEfetivada($previsao->uuid)) {
                throw new DomainException('Não é permitido excluir previsão com competência já efetivada.');
            }

            $this->repository->delete($previsao);
        });
    }
}
