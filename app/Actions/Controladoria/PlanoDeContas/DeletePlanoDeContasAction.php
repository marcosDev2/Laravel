<?php

namespace App\Actions\Controladoria\PlanoDeContas;

use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use DomainException;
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
        $plano = $this->repo->findById($planoDeContasId);

        if ($plano && $this->repo->hasSubContas($plano->indice)) {
            throw new DomainException('Não é possível apagar plano que possui subcontas.');
        }

        // impedir remoção se houver históricos referenciando esta conta
        $historicoRepo = app(HistoricoRepository::class);
        if ($historicoRepo->existsByContaId($planoDeContasId)) {
            throw new DomainException('Não é possível apagar plano vinculado a um histórico.');
        }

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
