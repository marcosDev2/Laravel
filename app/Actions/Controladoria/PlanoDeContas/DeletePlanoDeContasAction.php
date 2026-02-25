<?php

namespace App\Actions\Controladoria\PlanoDeContas;

use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\OperacaoPadraoEmpresaRepository;
use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\PlanoDeContasDadosBancariosRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class DeletePlanoDeContasAction
{
    public function __construct(
        private PlanoDeContaRepository $repo,
        private EmpresaPlanoDeContasRepository $repoEmpresaPlanoDeContas,
        private SaldoInicialContaRepository $repoSaldoInicialConta,
        private PlanoDeContasDadosBancariosRepository $dadosBancariosRepo,
        private ParametroPorEmpresaRepository $parametroPorEmpresaRepo,
        private OperacaoPadraoEmpresaRepository $operacaoPadraoEmpresaRepo
    ) {
    }

    public function execute(string $planoDeContasUuid): void
    {
        $plano = $this->repo->findByUuid($planoDeContasUuid);

        if ($plano && $this->repo->hasSubContas($plano->indice)) {
            throw new DomainException('Não é possível apagar plano que possui subcontas.');
        }

        // impedir remoção se houver históricos referenciando esta conta
        $historicoRepo = app(HistoricoRepository::class);
        if ($plano && $historicoRepo->existsByContaUuid($plano->uuid)) {
            throw new DomainException('Não é possível apagar plano vinculado a um histórico.');
        }

        if ($plano && $this->parametroPorEmpresaRepo->existsByContaFluxoUuid($plano->uuid)) {
            throw new DomainException('Não é possível apagar plano vinculado como conta fluxo em parâmetro por empresa.');
        }

        if ($plano && $this->operacaoPadraoEmpresaRepo->existsByContaFluxoUuid($plano->uuid)) {
            throw new DomainException('Não é possível apagar plano vinculado como conta fluxo em operação padrão.');
        }

        DB::transaction(function () use ($planoDeContasUuid) {
            // obtém ids dos vínculos (empresa_plano_de_contas)
            $ids = $this->repoEmpresaPlanoDeContas->getUuidsByPlanoDeContasUuid($planoDeContasUuid);

            // deleta saldos vinculados a esses ids
            if (!empty($ids)) {
                $this->repoSaldoInicialConta->deleteByEmpresaPlanoDeContasUuids($ids);
            }

            // deleta dados bancários associados
            $this->dadosBancariosRepo->deleteByPlanoUuid($planoDeContasUuid);

            // deleta vínculos
            $this->repoEmpresaPlanoDeContas->deleteByPlanoDeContasUuid($planoDeContasUuid);

            // deleta o plano
            $this->repo->deleteByUuid($planoDeContasUuid);
        });
    }
}
