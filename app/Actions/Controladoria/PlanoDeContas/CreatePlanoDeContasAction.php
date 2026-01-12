<?php

namespace App\Actions\Controladoria\PlanoDeContas;

use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatePlanoDeContasAction
{
    public function __construct(
        private PlanoDeContaRepository $planoRepo,
        private SaldoInicialContaRepository $saldoRepo,
        private EmpresaRepository $empresaRepo
    ) {
    }

    public function execute(array $data): array
    {
        // regra contábil
        if (($data['conta_sintetica'] ?? false) && ($data['conta_fluxo'] ?? false)) {
            throw new DomainException('Conta sintética não pode ser conta fluxo.');
        }

        // normaliza empresas (aceita string ou array)
        $uuidsEmpresa = $data['uuid_empresa'] ?? null;
        if (empty($uuidsEmpresa)) {
            throw new DomainException('uuid_empresa é obrigatório.');
        }
        $uuidsEmpresa = is_array($uuidsEmpresa) ? $uuidsEmpresa : [$uuidsEmpresa];

        $temSaldoInicial = array_key_exists('saldo_inicial', $data)
            && $data['saldo_inicial'] !== null
            && (float) $data['saldo_inicial'] != 0.0;

        if ($temSaldoInicial && empty($data['data_saldo_inicial'])) {
            throw new DomainException('Data do saldo inicial é obrigatória quando há saldo inicial.');
        }

        $uuidsEmpresa = is_array($uuidsEmpresa) ? $uuidsEmpresa : [$uuidsEmpresa];

        return DB::transaction(function () use ($data, $uuidsEmpresa, $temSaldoInicial) {

            $baseUuid = $data['uuid'] ?? (string) Str::uuid();

            return collect($uuidsEmpresa)->map(function (string $uuidEmpresa) use ($data, $baseUuid, $temSaldoInicial) {

                // 🔑 AQUI acontece a conversão
                $idEmpresa = $this->empresaRepo->getIdByUuid($uuidEmpresa);

                // 1) cria o plano de contas
                $plano = $this->planoRepo->create([
                    'uuid' => $baseUuid,
                    'id_empresa' => $idEmpresa, // AGORA é id
                    'natureza_da_conta' => $data['natureza_da_conta'],
                    'indice' => $data['indice'],
                    'descricao' => $data['descricao'],
                    'conta_sintetica' => $data['conta_sintetica'],
                    'conta_fluxo' => $data['conta_fluxo'],
                    'conta_bancaria' => $data['conta_bancaria'],
                    'ativo' => $data['ativo'],
                ]);

                // 2) saldo inicial
                if ($temSaldoInicial) {
                    $this->saldoRepo->updateOrCreate(
                        [
                            'id_empresa' => $idEmpresa,
                            'plano_de_contas_id' => $plano->id,
                            'data_referencia' => $data['data_saldo_inicial'],
                        ],
                        [
                            'saldo' => $data['saldo_inicial'],
                        ]
                    );
                }

                return $plano;
            })->all();
        });

    }
}
