<?php

namespace App\Actions\Controladoria\PlanoDeContas;

use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use App\Repositories\Controladoria\PlanoDeContasDadosBancariosRepository;
use App\Repositories\Crm\EmpresaRepository;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatePlanoDeContasAction
{
    public function __construct(
        private PlanoDeContaRepository $planoRepo,
        private EmpresaPlanoDeContasRepository $vinculoRepo,
        private SaldoInicialContaRepository $saldoRepo,
        private EmpresaRepository $empresaRepo,
        private PlanoDeContasDadosBancariosRepository $dadosBancariosRepo
    ) {
    }

    public function execute(array $data): array
    {
        $uuidsEmpresa = $this->normalizeEmpresas($data);

        return DB::transaction(function () use ($data, $uuidsEmpresa) {
            $plano = $this->getOrCreatePlano($data);

            $vinculos = [];
            foreach ($uuidsEmpresa as $uuidEmpresa) {
                $empresa = $this->getEmpresaOrFail($uuidEmpresa);

                $vinculo = $this->getOrCreateVinculoAtivo($empresa->uuid, $plano->uuid);

                $this->applySaldosIniciais(
                    vinculoUuid: $vinculo->uuid,
                    uuidEmpresa: $uuidEmpresa,
                    saldosIniciais: $data['saldos_iniciais'] ?? []
                );

                $vinculos[] = [
                    'empresa_uuid' => $empresa->uuid,
                    'uuid_empresa' => $uuidEmpresa,
                    'empresa_plano_de_contas_uuid' => $vinculo->uuid,
                ];
            }

            $this->syncDadosBancarios($plano->uuid, $data);

            return [
                'plano' => $plano,
                'vinculos' => $vinculos,
            ];
        });
    }

    private function normalizeEmpresas(array $data): array
    {
        $uuids = $data['uuid_empresa'] ?? null;

        if (empty($uuids)) {
            throw new DomainException('uuid_empresa é obrigatório.');
        }

        $uuids = is_array($uuids) ? $uuids : [$uuids];

        // remove vazios + unique + reindex
        $uuids = array_values(array_unique(array_filter($uuids)));

        if (empty($uuids)) {
            throw new DomainException('uuid_empresa é obrigatório.');
        }

        return $uuids;
    }

    private function getOrCreatePlano(array $data)
    {
        $indice = $data['indice'] ?? null;
        if (empty($indice)) {
            throw new DomainException('indice é obrigatório.');
        }

        $plano = $this->planoRepo->findByIndice($indice);
        if ($plano) {
            return $plano;
        }

        return $this->planoRepo->create([
            'uuid' => $data['uuid'] ?? Str::uuid()->toString(),
            'indice' => $indice,
            'indice_cosif' => $data['indice_cosif'] ?? null,
            'indice_contabilidade' => $data['indice_contabilidade'] ?? null,
            'descricao' => $data['descricao'] ?? null,
            'natureza_da_conta' => $data['natureza_da_conta'] ?? 0,
            'conta_sintetica' => (bool) ($data['conta_sintetica'] ?? false),
            'conta_fluxo' => (bool) ($data['conta_fluxo'] ?? false),
            'conta_bancaria' => (bool) ($data['conta_bancaria'] ?? false),
            'ativo' => (bool) ($data['ativo'] ?? true),
        ]);
    }

    private function getEmpresaOrFail(string $uuidEmpresa)
    {
        $empresa = $this->empresaRepo->findByUuid($uuidEmpresa);

        if (!$empresa) {
            throw new DomainException("Empresa não encontrada para uuid_empresa: {$uuidEmpresa}");
        }

        return $empresa;
    }

    private function getOrCreateVinculoAtivo(string $empresaUuid, string $planoUuid)
    {
        $vinculo = $this->vinculoRepo->firstOrCreateByEmpresaAndPlano($empresaUuid, $planoUuid);

        if (!$vinculo->ativo) {
            $vinculo->ativo = true;
            $vinculo->save();
        }

        return $vinculo;
    }

    private function applySaldosIniciais(string $vinculoUuid, string $uuidEmpresa, array $saldosIniciais): void
    {
        if (empty($saldosIniciais)) {
            return;
        }

        foreach ($saldosIniciais as $item) {
            if (($item['uuid_empresa'] ?? null) !== $uuidEmpresa) {
                continue;
            }

            $valor = $item['saldo_inicial'] ?? null;
            $dataRef = $item['data_saldo_inicial'] ?? null;

            if ($valor === null || empty($dataRef)) {
                continue;
            }

            $date = Carbon::parse($dataRef)->toDateString();

            $this->saldoRepo->upsertByEmpresaPlanoUuid(
                $vinculoUuid,
                (float) $valor,
                $date,
                $uuidEmpresa
            );
        }
    }

    private function syncDadosBancarios(string $planoUuid, array $data): void
    {
        $isContaBancaria = (bool) ($data['conta_bancaria'] ?? false);

        if (!$isContaBancaria) {
            $this->dadosBancariosRepo->deleteByPlanoUuid($planoUuid);
            return;
        }

        $records = $this->resolveDadosBancariosRecords($data);

        if (empty($records)) {
            return;
        }

        $this->dadosBancariosRepo->sync($planoUuid, $records);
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
