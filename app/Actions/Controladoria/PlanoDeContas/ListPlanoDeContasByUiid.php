<?php

namespace App\Actions\Controladoria\PlanoDeContas;

use App\Repositories\Controladoria\PlanoDeContaRepository;
use Symfony\Component\HttpFoundation\Response;

class ListPlanoDeContasByUiid
{
    public function __construct(
        private PlanoDeContaRepository $repo
    ) {
    }

    public function execute(string $uuid)
    {
        $plano = $this->repo->findByUuid($uuid);

        if (!$plano) {
            abort(Response::HTTP_NOT_FOUND, 'Plano de contas não encontrado');
        }

        // busca vínculos (empresas + saldos) para este índice
        $vinculos = $this->repo->getVinculosByIndice($plano->indice);

        $uuidsEmpresa = [];
        $saldosIniciais = [];

        foreach ($vinculos as $row) {
            if (!empty($row->uuid_empresa) && !in_array($row->uuid_empresa, $uuidsEmpresa, true)) {
                $uuidsEmpresa[] = $row->uuid_empresa;
            }

            if (!empty($row->uuid_empresa) && isset($row->saldo_inicial)) {
                $saldosIniciais[] = [
                    'uuid_empresa' => $row->uuid_empresa,
                    'saldo_inicial' => (float) $row->saldo_inicial,
                    'data_saldo_inicial' => $row->data_saldo_inicial ?? null,
                ];
            }
        }

        $primeiroDadoBancario = ($plano->dadosBancarios ?? collect())->first();

        $saldoInicial = null;
        $dataSaldoInicial = null;

        if ($primeiroDadoBancario) {
            $dataSaldo = $primeiroDadoBancario->data_saldo_inicial;
            $dataSaldoInicial = $dataSaldo instanceof \DateTimeInterface
                ? $dataSaldo->format('Y-m-d')
                : $dataSaldo;

            if ($primeiroDadoBancario->saldo_inicial !== null) {
                $saldoInicial = (float) $primeiroDadoBancario->saldo_inicial;
            }
        }

        $dadosBancariosPayload = $this->formatDadosBancarios($primeiroDadoBancario);

        $data = [
            'uuid' => $plano->uuid,
            'uuid_empresa' => $uuidsEmpresa,
            'natureza_da_conta' => (int) $plano->natureza_da_conta,
            'indice' => $plano->indice,
            'indice_cosif' => $plano->indice_cosif,
            'indice_contabilidade' => $plano->indice_contabilidade,
            'descricao' => $plano->descricao,
            'conta_sintetica' => (bool) $plano->conta_sintetica,
            'conta_fluxo' => (bool) $plano->conta_fluxo,
            'conta_bancaria' => (bool) $plano->conta_bancaria,
            'saldos_iniciais' => $saldosIniciais,
            'dados_bancarios' => $dadosBancariosPayload,
            'dados_bancarios_uuid' => $primeiroDadoBancario?->uuid,
            'banco_uuid' => $primeiroDadoBancario?->banco_uuid,
            'agencia' => $primeiroDadoBancario?->agencia,
            'agencia_digito' => $primeiroDadoBancario?->agencia_digito,
            'conta' => $primeiroDadoBancario?->conta,
            'conta_digito' => $primeiroDadoBancario?->conta_digito,
            'data_saldo_inicial' => $dataSaldoInicial,
            'saldo_inicial' => $saldoInicial,
            'ativo' => (bool) $plano->ativo,
        ];

        return [
            'data' => $data,
        ];
    }

    private function formatDadosBancarios($dado): ?array
    {
        if (!$dado) {
            return null;
        }

        $dataSaldo = $dado->data_saldo_inicial;
        $dataSaldoFormatada = $dataSaldo instanceof \DateTimeInterface
            ? $dataSaldo->format('Y-m-d')
            : $dataSaldo;

        return [
            'banco_uuid' => $dado->banco_uuid,
            'agencia' => $dado->agencia,
            'agencia_digito' => $dado->agencia_digito,
            'conta' => $dado->conta,
            'conta_digito' => $dado->conta_digito,
            'data_saldo_inicial' => $dataSaldoFormatada,
            'saldo_inicial' => $dado->saldo_inicial !== null ? (float) $dado->saldo_inicial : null,
        ];
    }
}