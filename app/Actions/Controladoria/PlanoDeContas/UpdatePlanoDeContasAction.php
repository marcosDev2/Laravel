<?php

namespace App\Actions\Controladoria\PlanoDeContas;

use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\OperacaoPadraoEmpresaRepository;
use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use App\Repositories\Controladoria\PlanoDeContasDadosBancariosRepository;
use App\Repositories\Crm\EmpresaRepository;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdatePlanoDeContasAction
{
    public function __construct(
        private PlanoDeContaRepository $planoRepo,
        private EmpresaPlanoDeContasRepository $vinculoRepo,
        private HistoricoRepository $historicoRepo,
        private OperacaoPadraoEmpresaRepository $operacaoPadraoEmpresaRepo,
        private ParametroPorEmpresaRepository $parametroPorEmpresaRepo,
        private SaldoInicialContaRepository $saldoRepo,
        private EmpresaRepository $empresaRepo,
        private PlanoDeContasDadosBancariosRepository $dadosBancariosRepo
    ) {
    }

    public function execute(string $uuidPlano, array $data): void
    {
        DB::transaction(function () use ($uuidPlano, $data) {
            $uuids = isset($data['uuid_pessoas']) ? (array) $data['uuid_pessoas'] : [];
            $uuids = array_values(array_unique(array_filter($uuids)));

            $empresaMap = [];
            $missing = [];
            foreach ($uuids as $u) {
                $empresa = $this->empresaRepo->findByPessoaUuid($u);
                if (!$empresa) {
                    $missing[] = $u;
                    continue;
                }
                $empresaMap[$empresa->uuid] = $empresa->pessoa_uuid;
            }
            if (!empty($missing)) {
                throw new DomainException('Empresas não encontradas: ' . implode(', ', $missing));
            }

            $plano = $this->planoRepo->findByUuid($uuidPlano);
            if (!$plano) {
                throw new DomainException('Plano de contas não encontrado.');
            }

            if (array_key_exists('ativo', $data) && (bool) $data['ativo'] === false) {
                $this->ensureContaSemVinculosParaInativarOuExcluir($plano->uuid, 'inativar');
            }

            if (
                array_key_exists('conta_fluxo', $data)
                && (bool) $plano->conta_fluxo === true
                && (bool) $data['conta_fluxo'] === false
            ) {
                if ($this->operacaoPadraoEmpresaRepo->existsByContaFluxoUuid($plano->uuid)) {
                    throw new DomainException('Não é possível remover conta fluxo: existe vínculo com operação padrão.');
                }

                if ($this->parametroPorEmpresaRepo->existsByContaFluxoUuid($plano->uuid)) {
                    throw new DomainException('Não é possível remover conta fluxo: existe vínculo com parâmetro por empresa.');
                }
            }

            $oldIndice = $plano->indice;

            $shouldBecomeSintetica = null;
            if (array_key_exists('conta_sintetica', $data)) {
                $shouldBecomeSintetica = filter_var(
                    $data['conta_sintetica'],
                    FILTER_VALIDATE_BOOLEAN,
                    FILTER_NULL_ON_FAILURE
                );

                if ($shouldBecomeSintetica === null) {
                    $shouldBecomeSintetica = (bool) $data['conta_sintetica'];
                }
            }

            $isCurrentlySintetica = (bool) $plano->conta_sintetica;

            if ($shouldBecomeSintetica === true && $isCurrentlySintetica === false) {
                if ($this->planoRepo->hasSubContas($plano->indice)) {
                    throw new DomainException('Conta analítica com subcontas não pode ser convertida para sintética.');
                }
            }

            // usa repository para sincronizar vínculos e remover os não informados
            $removedVinculos = $this->vinculoRepo->syncByPlanoUuid($plano->uuid, $empresaMap);

            if (!empty($removedVinculos)) {
                $this->saldoRepo->deleteByEmpresaPlanoDeContasUuids($removedVinculos);
            }

            $contaBancaria = array_key_exists('conta_bancaria', $data)
                ? (bool) $data['conta_bancaria']
                : (bool) $plano->conta_bancaria;

            // atualiza dados do plano
            $plano->update([
                'indice' => $data['indice'],
                'indice_cosif' => array_key_exists('indice_cosif', $data) ? $data['indice_cosif'] : $plano->indice_cosif,
                'indice_contabilidade' => array_key_exists('indice_contabilidade', $data) ? $data['indice_contabilidade'] : $plano->indice_contabilidade,
                'descricao' => $data['descricao'] ?? $plano->descricao,
                'natureza_da_conta' => $data['natureza_da_conta'] ?? $plano->natureza_da_conta,
                'conta_sintetica' => $data['conta_sintetica'] ?? $plano->conta_sintetica,
                'conta_fluxo' => $data['conta_fluxo'] ?? $plano->conta_fluxo,
                'conta_bancaria' => $contaBancaria,
                'ativo' => $data['ativo'] ?? $plano->ativo,
            ]);

            $this->syncDadosBancarios($plano->uuid, $data, $contaBancaria);

            if (!empty($oldIndice) && $oldIndice !== $data['indice']) {
                $this->planoRepo->rebaseIndice($oldIndice, $data['indice']);
            }

            // tratar saldos iniciais por empresa (array de objetos) usando repositories
            if (!empty($data['saldos_iniciais']) && is_array($data['saldos_iniciais'])) {
                foreach ($data['saldos_iniciais'] as $item) {
                    $uuidPessoa = $item['uuid_pessoa'] ?? null;
                    $valor = $item['saldo_inicial'] ?? null;
                    $dataRef = $item['data_saldo_inicial'] ?? null;

                    if (empty($uuidPessoa) || $valor === null || empty($dataRef)) {
                        continue;
                    }

                    $empresa = $this->empresaRepo->findByPessoaUuid($uuidPessoa);
                    if (!$empresa) {
                        throw new DomainException("Empresa não encontrada para saldo inicial: {$uuidPessoa}");
                    }

                    $vinculo = $this->vinculoRepo->firstOrCreateByEmpresaAndPlano(
                        $empresa->uuid,
                        $plano->uuid,
                        $empresa->pessoa_uuid
                    );

                    $date = Carbon::parse($dataRef)->toDateString();
                    $this->saldoRepo->upsertByEmpresaPlanoUuid(
                        $vinculo->uuid,
                        (float) $valor,
                        $date,
                        $empresa->uuid,
                        $empresa->pessoa_uuid
                    );
                }
            }
        });
    }

    private function ensureContaSemVinculosParaInativarOuExcluir(string $planoUuid, string $acao): void
    {
        if ($this->historicoRepo->existsByContaUuid($planoUuid)) {
            throw new DomainException("Não é possível {$acao} conta contábil vinculada a histórico.");
        }

        if ($this->parametroPorEmpresaRepo->existsByContaFluxoUuid($planoUuid)) {
            throw new DomainException("Não é possível {$acao} conta contábil vinculada como conta fluxo no parâmetro por empresa.");
        }

        if ($this->operacaoPadraoEmpresaRepo->existsByContaFluxoUuid($planoUuid)) {
            throw new DomainException("Não é possível {$acao} conta contábil vinculada como conta fluxo na operação padrão.");
        }
    }

    private function syncDadosBancarios(string $planoUuid, array $data, bool $isContaBancaria): void
    {
        if (!$isContaBancaria) {
            $this->dadosBancariosRepo->deleteByPlanoUuid($planoUuid);
            return;
        }

        $records = $this->resolveDadosBancariosRecords($data);

        if (empty($records)) {
            return;
        }

        $this->dadosBancariosRepo->sync(
            $planoUuid,
            $records,
            $data['dados_bancarios_deleted_uuids'] ?? []
        );
    }

    private function resolveDadosBancariosRecords(array $data): array
    {
        $records = $data['dados_bancarios'] ?? [];

        if (!empty($records)) {
            return $records;
        }

        $payload = [
            'uuid' => $data['dados_bancarios_uuid'] ?? null,
            'banco_uuid' => $data['banco_uuid'] ?? null,
            'agencia' => $data['agencia'] ?? null,
            'agencia_digito' => $data['agencia_digito'] ?? null,
            'conta' => $data['conta'] ?? null,
            'conta_digito' => $data['conta_digito'] ?? null,
            'data_saldo_inicial' => $data['data_saldo_inicial'] ?? null,
            'saldo_inicial' => $data['saldo_inicial'] ?? null,
        ];

        foreach ($payload as $value) {
            if ($value !== null && $value !== '') {
                return [$payload];
            }
        }

        return [];
    }
}
