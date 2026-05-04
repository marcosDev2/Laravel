<?php

namespace App\Repositories\Lancamento\Ciot;

use App\DTOs\Lancamento\Ciot\CiotParcelaData;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CiotRepository
{
    public function findProdutoUuidByCodigo(string $codigo): ?string
    {
        return DB::table('comercial.produto_servicos')
            ->where(function ($query) use ($codigo) {
                $query->whereRaw('upper(codigo) = ?', [mb_strtoupper($codigo)])
                    ->orWhereRaw('upper(nome) = ?', [mb_strtoupper($codigo)]);
            })
            ->where('ativo', true)
            ->value('uuid');
    }

    public function findEmpresaByCpfCnpj(string $cpfCnpj): ?object
    {
        return DB::table('crm.empresa as e')
            ->join('crm.pessoa as p', 'p.uuid', '=', 'e.pessoa_uuid')
            ->whereRaw("regexp_replace(p.cpf_cnpj, '[^0-9]', '', 'g') = ?", [$cpfCnpj])
            ->where('e.ativo', true)
            ->where('p.ativo', true)
            ->select([
                'e.uuid',
                'e.pessoa_uuid',
                'p.cpf_cnpj',
                'p.nome',
            ])
            ->first();
    }

    public function findEmpresaByPessoaUuid(string $pessoaUuid): ?object
    {
        return DB::table('crm.empresa as e')
            ->join('crm.pessoa as p', 'p.uuid', '=', 'e.pessoa_uuid')
            ->where('e.pessoa_uuid', $pessoaUuid)
            ->where('e.ativo', true)
            ->where('p.ativo', true)
            ->select([
                'e.uuid',
                'e.pessoa_uuid',
                'p.cpf_cnpj',
                'p.nome',
            ])
            ->first();
    }

    public function findTransportadoraByCpfCnpj(string $cpfCnpj): ?object
    {
        return DB::table('crm.transportadora as t')
            ->join('crm.pessoa as p', 'p.uuid', '=', 't.pessoa_uuid')
            ->whereRaw("regexp_replace(p.cpf_cnpj, '[^0-9]', '', 'g') = ?", [$cpfCnpj])
            ->where('p.ativo', true)
            ->select([
                't.pessoa_uuid as uuid',
                't.rntrc',
                'p.cpf_cnpj',
                'p.nome',
            ])
            ->first();
    }

    public function findTransportadoraByUuid(string $uuid): ?object
    {
        return DB::table('crm.transportadora as t')
            ->join('crm.pessoa as p', 'p.uuid', '=', 't.pessoa_uuid')
            ->where('t.pessoa_uuid', $uuid)
            ->where('p.ativo', true)
            ->select([
                't.pessoa_uuid as uuid',
                't.rntrc',
                'p.cpf_cnpj',
                'p.nome',
            ])
            ->first();
    }

    public function findMotoristaByCpf(string $cpf): ?object
    {
        return DB::table('crm.pessoa as p')
            ->join('crm.motorista as m', 'm.pessoa_uuid', '=', 'p.uuid')
            ->whereRaw("regexp_replace(p.cpf_cnpj, '[^0-9]', '', 'g') = ?", [$cpf])
            ->select(['p.uuid', 'p.nome', 'p.cpf_cnpj'])
            ->first();
    }

    public function findCidadeByIbgeCodigo(string $codigo): ?object
    {
        return DB::table('public.cidades')
            ->select(['uuid', 'nome', 'ibge_cod'])
            ->where('ibge_cod', (int) $codigo)
            ->whereNull('deleted_at')
            ->first();
    }

    public function findTipoDocumentoBySigla(string $sigla): ?object
    {
        return DB::table('faturamento.tipo_documento')
            ->select(['uuid', 'nome', 'sigla'])
            ->whereRaw('upper(sigla) = ?', [mb_strtoupper($sigla)])
            ->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findResumoByCiotNumero(string $ciotNumero, string $contratanteTransportadoraUuid): ?array
    {
        $base = DB::table('lancamento.lancamento_detalhado_documentos as ciot')
            ->join('lancamento.lancamento_detalhado_contratante as contratante', 'contratante.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->join('lancamento.lancamento_integracao as integracao', 'integracao.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->leftJoin('lancamento.lancamento_detalhado_documentos as documento', function ($join): void {
                $join->on('documento.lancamento_uuid', '=', 'ciot.lancamento_uuid')
                    ->where('documento.tipo_referencia', '=', 'DOCUMENTO');
            })
            ->leftJoin('lancamento.lancamento_detalhado_proprietario as proprietario', 'proprietario.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->leftJoin('lancamento.lancamento_detalhado_motorista as motorista', 'motorista.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->leftJoin('lancamento.lancamento_detalhado_periodo_viagem as periodo', 'periodo.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->leftJoin('lancamento.lancamento_detalhado_beneficiario as beneficiario', 'beneficiario.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->leftJoin('lancamento.lancamento_detalhado_informacoes_saldo as saldo', 'saldo.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->leftJoin('lancamento.lancamento_item as item', 'item.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->where('ciot.tipo_referencia', 'CIOT')
            ->where('ciot.numero', $ciotNumero)
            ->where('contratante.pessoa_uuid_transportadora', $contratanteTransportadoraUuid)
            ->select([
                'ciot.lancamento_uuid',
                'ciot.numero as ciot_numero',
                'integracao.protocolo_integracao as protocolo_antt',
                'integracao.tipo_operacao_integracao as tipo_operacao',
                'documento.tipo as documento_tipo',
                'documento.numero as documento_numero',
                'documento.serie as documento_serie',
                'proprietario.cpf_cnpj as contratado_cpf_cnpj',
                'proprietario.nome as contratado_nome',
                'motorista.cpf as motorista_cpf',
                'motorista.nome as motorista_nome',
                'motorista.celular as motorista_celular',
                'periodo.inicio as data_inicio',
                'periodo.fim_previsto as data_fim_previsto',
                'periodo.fim_efetivo as data_fim_efetivo',
                'periodo.cancelamento as data_cancelamento',
                'integracao.motivo_cancelamento',
                'integracao.protocolo_antt_cancelamento',
                'integracao.cancelado_em',
                'integracao.protocolo_antt_encerramento',
                'integracao.dados_encerramento',
                'integracao.encerrado_em',
                'beneficiario.tipo_beneficiario',
                'saldo.valor_total_frete',
                'saldo.valor_total',
                'saldo.valor_pedagio',
                'saldo.valor_acrescimo',
                'saldo.outros',
                'saldo.ppt_motorista',
                'saldo.ppt_empresa',
                DB::raw("MAX(CASE WHEN item.lancamento_status = 'C' THEN 1 ELSE 0 END) as has_cancelado"),
                DB::raw("COALESCE(integracao.status_operacional, CASE WHEN MAX(CASE WHEN item.lancamento_status = 'C' THEN 1 ELSE 0 END) = 1 THEN 'CANCELADO' ELSE 'EMITIDO' END) as status_operacional"),
            ])
            ->groupBy([
                'ciot.lancamento_uuid',
                'ciot.numero',
                'integracao.protocolo_integracao',
                'integracao.tipo_operacao_integracao',
                'integracao.status_operacional',
                'integracao.motivo_cancelamento',
                'integracao.protocolo_antt_cancelamento',
                'integracao.cancelado_em',
                'integracao.protocolo_antt_encerramento',
                'integracao.dados_encerramento',
                'integracao.encerrado_em',
                'documento.tipo',
                'documento.numero',
                'documento.serie',
                'proprietario.cpf_cnpj',
                'proprietario.nome',
                'motorista.cpf',
                'motorista.nome',
                'motorista.celular',
                'periodo.inicio',
                'periodo.fim_previsto',
                'periodo.fim_efetivo',
                'periodo.cancelamento',
                'beneficiario.tipo_beneficiario',
                'saldo.valor_total_frete',
                'saldo.valor_total',
                'saldo.valor_pedagio',
                'saldo.valor_acrescimo',
                'saldo.outros',
                'saldo.ppt_motorista',
                'saldo.ppt_empresa',
            ])
            ->first();

        if ($base === null) {
            return null;
        }

        $veiculos = DB::table('lancamento.lancamento_detalhado_veiculo as detalhe')
            ->join('lancamento.veiculo as veiculo', 'veiculo.uuid', '=', 'detalhe.veiculo_uuid')
            ->where('detalhe.lancamento_uuid', $base->lancamento_uuid)
            ->select([
                'detalhe.veiculo_tipo as tipo',
                'veiculo.placa',
                'veiculo.rntrc',
            ])
            ->get()
            ->sortBy(static fn (object $veiculo): array => [
                match ((string) $veiculo->tipo) {
                    'CAVALO' => 0,
                    'CARRETA_1' => 1,
                    'CARRETA_2' => 2,
                    'CARRETA_3' => 3,
                    default => 99,
                },
                (string) $veiculo->tipo,
            ])
            ->map(fn (object $veiculo): array => [
                'tipo' => (string) $veiculo->tipo,
                'placa' => (string) $veiculo->placa,
                'rntrc' => (string) $veiculo->rntrc,
            ])
            ->all();

        $cancelamentoData = $base->cancelado_em ?? $base->data_cancelamento;
        $cancelamento = null;
        $encerramentoData = $base->encerrado_em;
        $encerramentoDados = $this->decodeJsonColumn($base->dados_encerramento);
        $encerramento = null;

        if ($base->motivo_cancelamento !== null || $base->protocolo_antt_cancelamento !== null || $cancelamentoData !== null) {
            $cancelamento = [
                'motivo' => $base->motivo_cancelamento,
                'protocolo_antt' => $base->protocolo_antt_cancelamento,
                'data' => $cancelamentoData,
            ];
        }

        if ($base->protocolo_antt_encerramento !== null || $encerramentoData !== null || $encerramentoDados !== null) {
            $encerramento = [
                'protocolo_antt' => $base->protocolo_antt_encerramento,
                'data' => $encerramentoData,
                'dados' => $encerramentoDados,
            ];
        }

        return [
            'lancamento_uuid' => (string) $base->lancamento_uuid,
            'ciot_numero' => (string) $base->ciot_numero,
            'status' => (string) $base->status_operacional,
            'protocolo_antt' => $base->protocolo_antt,
            'tipo_operacao' => $base->tipo_operacao,
            'documento' => [
                'tipo' => $base->documento_tipo,
                'numero' => $base->documento_numero,
                'serie' => $base->documento_serie,
            ],
            'contratado' => [
                'cpf_cnpj' => $base->contratado_cpf_cnpj,
                'nome' => $base->contratado_nome,
            ],
            'motorista' => [
                'cpf' => $base->motorista_cpf,
                'nome' => $base->motorista_nome,
                'celular' => $base->motorista_celular,
            ],
            'veiculos' => $veiculos,
            'datas' => [
                'inicio' => $base->data_inicio,
                'fim_previsto' => $base->data_fim_previsto,
                'fim_efetivo' => $base->data_fim_efetivo,
                'cancelamento' => $cancelamentoData,
                'encerramento' => $encerramentoData,
            ],
            'cancelamento' => $cancelamento,
            'encerramento' => $encerramento,
            'pagamento' => [
                'tipo_beneficiario' => $base->tipo_beneficiario,
                'valor_total_frete' => $base->valor_total_frete,
                'valor_total' => $base->valor_total,
                'valor_pedagio' => $base->valor_pedagio,
                'valor_acrescimo' => $base->valor_acrescimo,
                'outros' => $base->outros,
                'ppt_motorista' => $base->ppt_motorista,
                'ppt_empresa' => $base->ppt_empresa,
            ],
        ];
    }

    /**
     * @return array{lancamento_uuid:string,ciot_numero:string,status:string,tipo_viagem:int,data_inicio:?string,data_fim:?string,emitido_em:?CarbonInterface}|null
     */
    public function findForCancelByCiotNumero(string $ciotNumero, string $contratanteTransportadoraUuid): ?array
    {
        $row = DB::table('lancamento.lancamento_detalhado_documentos as ciot')
            ->join('lancamento.lancamento_detalhado_contratante as contratante', 'contratante.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->join('lancamento.lancamento_integracao as integracao', 'integracao.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->leftJoin('lancamento.lancamento_detalhado_periodo_viagem as periodo', 'periodo.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->leftJoin('lancamento.lancamento_item as item', 'item.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->where('ciot.tipo_referencia', 'CIOT')
            ->where('ciot.numero', $ciotNumero)
            ->where('contratante.pessoa_uuid_transportadora', $contratanteTransportadoraUuid)
            ->select([
                'ciot.lancamento_uuid',
                'ciot.numero as ciot_numero',
                'periodo.inicio as data_inicio',
                'periodo.fim_previsto as data_fim',
                'integracao.created_at as emitido_em',
                DB::raw("COALESCE(NULLIF(integracao.payload_entrada_json #>> '{tipo_viagem}', ''), '0') as tipo_viagem"),
                DB::raw("COALESCE(integracao.status_operacional, CASE WHEN MAX(CASE WHEN item.lancamento_status = 'C' THEN 1 ELSE 0 END) = 1 THEN 'CANCELADO' ELSE 'EMITIDO' END) as status_operacional"),
            ])
            ->groupBy([
                'ciot.lancamento_uuid',
                'ciot.numero',
                'periodo.inicio',
                'periodo.fim_previsto',
                'integracao.created_at',
                'integracao.payload_entrada_json',
                'integracao.status_operacional',
            ])
            ->first();

        if ($row === null) {
            return null;
        }

        return [
            'lancamento_uuid' => (string) $row->lancamento_uuid,
            'ciot_numero' => (string) $row->ciot_numero,
            'status' => (string) $row->status_operacional,
            'tipo_viagem' => (int) $row->tipo_viagem,
            'data_inicio' => $row->data_inicio,
            'data_fim' => $row->data_fim,
            'emitido_em' => filled($row->emitido_em) ? Carbon::parse((string) $row->emitido_em) : null,
        ];
    }

    /**
     * @return array{lancamento_uuid:string,ciot_numero:string,status:string,tipo_viagem:int}|null
     */
    public function findForCloseByCiotNumero(string $ciotNumero, string $contratanteTransportadoraUuid): ?array
    {
        $row = DB::table('lancamento.lancamento_detalhado_documentos as ciot')
            ->join('lancamento.lancamento_detalhado_contratante as contratante', 'contratante.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->join('lancamento.lancamento_integracao as integracao', 'integracao.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->leftJoin('lancamento.lancamento_item as item', 'item.lancamento_uuid', '=', 'ciot.lancamento_uuid')
            ->where('ciot.tipo_referencia', 'CIOT')
            ->where('ciot.numero', $ciotNumero)
            ->where('contratante.pessoa_uuid_transportadora', $contratanteTransportadoraUuid)
            ->select([
                'ciot.lancamento_uuid',
                'ciot.numero as ciot_numero',
                DB::raw("COALESCE(NULLIF(integracao.payload_entrada_json #>> '{tipo_viagem}', ''), '0') as tipo_viagem"),
                DB::raw("COALESCE(integracao.status_operacional, CASE WHEN MAX(CASE WHEN item.lancamento_status = 'C' THEN 1 ELSE 0 END) = 1 THEN 'CANCELADO' ELSE 'EMITIDO' END) as status_operacional"),
            ])
            ->groupBy([
                'ciot.lancamento_uuid',
                'ciot.numero',
                'integracao.payload_entrada_json',
                'integracao.status_operacional',
            ])
            ->first();

        if ($row === null) {
            return null;
        }

        return [
            'lancamento_uuid' => (string) $row->lancamento_uuid,
            'ciot_numero' => (string) $row->ciot_numero,
            'status' => (string) $row->status_operacional,
            'tipo_viagem' => (int) $row->tipo_viagem,
        ];
    }

    /**
     * @param  array<string, mixed>  $respostaAnttCancelamento
     */
    public function markCiotAsCanceled(
        string $lancamentoUuid,
        string $motivo,
        ?string $protocoloAnttCancelamento,
        array $respostaAnttCancelamento,
        CarbonInterface $canceladoEm,
    ): void {
        DB::table('lancamento.lancamento_integracao')
            ->where('lancamento_uuid', $lancamentoUuid)
            ->update([
                'status_operacional' => 'CANCELADO',
                'motivo_cancelamento' => $motivo,
                'protocolo_antt_cancelamento' => $protocoloAnttCancelamento,
                'resposta_antt_cancelamento' => json_encode($respostaAnttCancelamento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'cancelado_em' => $canceladoEm,
                'updated_at' => now(),
            ]);

        DB::table('lancamento.lancamento_detalhado_periodo_viagem')
            ->where('lancamento_uuid', $lancamentoUuid)
            ->update([
                'cancelamento' => $canceladoEm,
                'updated_at' => now(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $dadosEncerramento
     * @param  array<string, mixed>  $respostaAnttEncerramento
     */
    public function markCiotAsClosed(
        string $lancamentoUuid,
        array $dadosEncerramento,
        ?string $protocoloAnttEncerramento,
        array $respostaAnttEncerramento,
        CarbonInterface $encerradoEm,
    ): void {
        DB::table('lancamento.lancamento_integracao')
            ->where('lancamento_uuid', $lancamentoUuid)
            ->update([
                'status_operacional' => 'ENCERRADO',
                'protocolo_antt_encerramento' => $protocoloAnttEncerramento,
                'dados_encerramento' => json_encode($dadosEncerramento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'resposta_antt_encerramento' => json_encode($respostaAnttEncerramento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'encerrado_em' => $encerradoEm,
                'updated_at' => now(),
            ]);
    }

    public function documentoDuplicado(
        string $contratanteTransportadoraUuid,
        string $tipoReferencia,
        string $numero,
        ?string $serie = null,
    ): bool {
        return DB::table('lancamento.lancamento_detalhado_documentos as ref')
            ->join('lancamento.lancamento_detalhado_contratante as contratante', 'contratante.lancamento_uuid', '=', 'ref.lancamento_uuid')
            ->join('lancamento.lancamento_item as li', 'li.lancamento_uuid', '=', 'ref.lancamento_uuid')
            ->where('contratante.pessoa_uuid_transportadora', $contratanteTransportadoraUuid)
            ->where('ref.tipo_referencia', $tipoReferencia)
            ->where('ref.numero', $numero)
            ->where('ref.serie', $serie)
            ->where('li.lancamento_status', '!=', 'C')
            ->exists();
    }

    public function hasTipo3Pendencia(
        string $contratanteTransportadoraUuid,
        string $contratadoCpfCnpj,
        string $contratadoRntrc,
    ): bool
    {
        $contratadoCpfCnpj = preg_replace('/\D/', '', $contratadoCpfCnpj) ?: '';
        $contratadoRntrc = preg_replace('/\D/', '', $contratadoRntrc) ?: '';

        if ($contratadoCpfCnpj === '' || $contratadoRntrc === '') {
            return false;
        }

        $rows = DB::table('lancamento.lancamento_detalhado_contratante as contratante')
            ->join('lancamento.lancamento_integracao as integracao', 'integracao.lancamento_uuid', '=', 'contratante.lancamento_uuid')
            ->join('lancamento.lancamento_detalhado_documentos as ciot', function ($join): void {
                $join->on('ciot.lancamento_uuid', '=', 'contratante.lancamento_uuid')
                    ->where('ciot.tipo_referencia', '=', 'CIOT');
            })
            ->join('lancamento.lancamento_detalhado_proprietario as proprietario', 'proprietario.lancamento_uuid', '=', 'contratante.lancamento_uuid')
            ->join('lancamento.lancamento_item as li', 'li.lancamento_uuid', '=', 'contratante.lancamento_uuid')
            ->where('contratante.pessoa_uuid_transportadora', $contratanteTransportadoraUuid)
            ->whereRaw("regexp_replace(coalesce(proprietario.cpf_cnpj, ''), '[^0-9]', '', 'g') = ?", [$contratadoCpfCnpj])
            ->whereRaw("regexp_replace(coalesce(integracao.payload_entrada_json #>> '{contratado,rntrc}', ''), '[^0-9]', '', 'g') = ?", [$contratadoRntrc])
            ->where('li.lancamento_status', '!=', 'C')
            ->select([
                'contratante.lancamento_uuid',
                DB::raw("integracao.payload_entrada_json #>> '{data_fim}' as data_fim"),
            ])
            ->distinct()
            ->get();

        $limitePendencia = Carbon::now()->subDays(30)->startOfDay();

        foreach ($rows as $row) {
            $dataFim = $row->data_fim;

            if (! is_string($dataFim) || trim($dataFim) === '') {
                continue;
            }

            try {
                if (Carbon::createFromFormat('Y-m-d', $dataFim)->startOfDay()->lte($limitePendencia)) {
                    return true;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $placas
     */
    public function placasEmConflitoTipo3(
        array $placas,
        string $contratanteTransportadoraUuid,
        string $contratadoCpfCnpj,
        string $contratadoRntrc,
    ): array
    {
        if ($placas === []) {
            return [];
        }

        $contratadoCpfCnpj = preg_replace('/\D/', '', $contratadoCpfCnpj) ?: '';
        $contratadoRntrc = preg_replace('/\D/', '', $contratadoRntrc) ?: '';

        $rows = DB::table('lancamento.lancamento_detalhado_veiculo as ldv')
            ->join('lancamento.veiculo as v', 'v.uuid', '=', 'ldv.veiculo_uuid')
            ->join('lancamento.lancamento_item as li', 'li.lancamento_uuid', '=', 'ldv.lancamento_uuid')
            ->join('lancamento.lancamento_integracao as integracao', 'integracao.lancamento_uuid', '=', 'ldv.lancamento_uuid')
            ->join('lancamento.lancamento_detalhado_contratante as contratante', 'contratante.lancamento_uuid', '=', 'ldv.lancamento_uuid')
            ->join('lancamento.lancamento_detalhado_documentos as ciot', function ($join): void {
                $join->on('ciot.lancamento_uuid', '=', 'ldv.lancamento_uuid')
                    ->where('ciot.tipo_referencia', '=', 'CIOT');
            })
            ->leftJoin('lancamento.lancamento_detalhado_proprietario as proprietario', 'proprietario.lancamento_uuid', '=', 'integracao.lancamento_uuid')
            ->whereIn('v.placa', $placas)
            ->where('li.lancamento_status', '!=', 'C')
            ->select([
                'v.placa',
                'integracao.lancamento_uuid',
                'contratante.pessoa_uuid_transportadora as contratante_transportadora_uuid',
                'proprietario.cpf_cnpj as contratado_cpf_cnpj',
                DB::raw("integracao.payload_entrada_json #>> '{contratado,rntrc}' as contratado_rntrc"),
            ])
            ->distinct()
            ->orderBy('v.placa')
            ->get();

        $contagemMesmaRelacaoPorPlaca = [];
        $conflitos = [];

        foreach ($rows as $row) {
            $placa = strtoupper((string) $row->placa);
            $rowContratadoCpfCnpj = preg_replace('/\D/', '', (string) ($row->contratado_cpf_cnpj ?? '')) ?: '';
            $rowContratadoRntrc = preg_replace('/\D/', '', (string) ($row->contratado_rntrc ?? '')) ?: '';

            $mesmaRelacao = $row->contratante_transportadora_uuid === $contratanteTransportadoraUuid
                && $rowContratadoCpfCnpj === $contratadoCpfCnpj
                && $rowContratadoRntrc === $contratadoRntrc;

            if (! $mesmaRelacao) {
                $conflitos[$placa] = true;

                continue;
            }

            $chaveRelacao = $placa.'|'.$row->lancamento_uuid;
            $contagemMesmaRelacaoPorPlaca[$placa][$chaveRelacao] = true;
        }

        foreach ($contagemMesmaRelacaoPorPlaca as $placa => $lancamentos) {
            if (count($lancamentos) >= 2) {
                $conflitos[$placa] = true;
            }
        }

        $placasConflitantes = array_keys($conflitos);
        sort($placasConflitantes);

        return $placasConflitantes;
    }

    /**
     * @return array<int, object>
     */
    public function tipoDocumentoRows(array $siglas): array
    {
        if ($siglas === []) {
            return [];
        }

        return DB::table('faturamento.tipo_documento')
            ->select(['uuid', 'sigla'])
            ->whereIn(DB::raw('upper(sigla)'), array_map('mb_strtoupper', $siglas))
            ->get()
            ->all();
    }

    /**
     * @param  array<int, CiotParcelaData>  $parcelas
     * @return array<int, array{tipo_documento_uuid:string,parcela:CiotParcelaData}>
     */
    public function resolveParcelaTipos(array $parcelas): array
    {
        $rows = $this->tipoDocumentoRows(array_map(
            static fn (CiotParcelaData $parcela) => $parcela->tipo,
            $parcelas
        ));

        $map = [];

        foreach ($rows as $row) {
            $map[mb_strtoupper((string) $row->sigla)] = (string) $row->uuid;
        }

        $result = [];

        foreach ($parcelas as $parcela) {
            $tipoDocumentoUuid = $map[$parcela->tipo] ?? null;

            if ($tipoDocumentoUuid === null) {
                continue;
            }

            $result[] = [
                'tipo_documento_uuid' => $tipoDocumentoUuid,
                'parcela' => $parcela,
            ];
        }

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJsonColumn(mixed $value): ?array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : null;
    }
}
