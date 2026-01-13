<?php

namespace App\Actions\Controladoria\PlanoDeContas;

use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use Illuminate\Support\Facades\DB;

class DeletePlanoDeContasAction
{
    public function __construct(
        private PlanoDeContaRepository $repo,
        private EmpresaPlanoDeContasRepository $repoEmpresaPlanoDeContas,
        private SaldoInicialContaRepository $repoSaldoInicialConta
    ) {
    }

    public function execute(int $planoDeContasId): void
    {
        DB::transaction(function () use ($planoDeContasId) {
            // obtém ids dos vínculos (empresa_plano_de_contas)
            $ids = $this->repoEmpresaPlanoDeContas->getIdsByPlanoDeContasId($planoDeContasId);

            // deleta saldos vinculados a esses ids
            if (!empty($ids)) {
                $this->repoSaldoInicialConta->deleteByEmpresaPlanoDeContasIds($ids);
            }

            // deleta vínculos
            $this->repoEmpresaPlanoDeContas->deleteByPlanoDeContasId($planoDeContasId);

            // deleta o plano (repository espera id)
            $this->repo->deleteById($planoDeContasId);
        });
    }
}
