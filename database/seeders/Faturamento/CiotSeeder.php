<?php

namespace Database\Seeders\Faturamento;

use Database\Seeders\Comercial\ProdutoServicosSeeder as ComercialProdutoServicosSeeder;
use Database\Seeders\Crm\CidadeSeeder;
use Database\Seeders\Crm\EstadoSeeder;
use Database\Seeders\Crm\PessoaConferenciaSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CiotSeeder extends Seeder
{
    private const SEQUENCE = 'lancamento.lancamento_numero_unico_seq';

    public function run(): void
    {
        $this->call([
            PessoaConferenciaSeeder::class,
            TipoDocumentoSeeder::class,
            ComercialProdutoServicosSeeder::class,
            EstadoSeeder::class,
        ]);

        $this->ensureCitiesAreSeeded();
        $contratante = $this->ensureContratanteContext();
        $this->ensureTiposDocumentoLiberados();

        $origemUuid = $this->cidadeUuidByIbge(CiotSeedHelper::ORIGEM_IBGE);
        $destinoUuid = $this->cidadeUuidByIbge(CiotSeedHelper::DESTINO_IBGE);
        $payloadEntrada = CiotSeedHelper::payloadEntrada();
        $payloadResposta = CiotSeedHelper::payloadResposta();
        $timestamp = CiotSeedHelper::UPDATED_AT;

        DB::table('lancamento.lancamento')->upsert(
            [[
                'uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                'numero_unico' => CiotSeedHelper::LANCAMENTO_NUMERO_UNICO,
                'numero_doc' => CiotSeedHelper::DOCUMENTO_NUMERO,
                'produto_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                'created_at' => CiotSeedHelper::CREATED_AT,
                'updated_at' => $timestamp,
            ]],
            ['uuid'],
            ['numero_unico', 'numero_doc', 'produto_uuid', 'updated_at']
        );

        DB::table('lancamento.lancamento_item')->upsert(
            [
                [
                    'uuid' => CiotSeedHelper::ITEM_SD_UUID,
                    'valor' => 5600,
                    'data' => CiotSeedHelper::DATA_FIM.' 00:00:00',
                    'peso_chegada' => null,
                    'lancamento_beneficiario_status' => 'D',
                    'lancamento_status' => 'L',
                    'data_aprovacao' => null,
                    'saldo_residual' => 0,
                    'conferido' => false,
                    'valor_taxa_posto_transp' => 0,
                    'valor_taxa_transportadora' => 0,
                    'cnpj_cpf_beneficiario' => CiotSeedHelper::CONTRATANTE_CPF_CNPJ,
                    'token' => 'ciot-seed-sd',
                    'motivo_reprovacao_uuid' => null,
                    'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_SD,
                    'liberado' => true,
                    'complemento_uuid' => null,
                    'empresa_uuid' => $contratante['empresa_uuid'],
                    'transportadora_uuid' => $contratante['pessoa_uuid'],
                    'faturado_transportadora' => false,
                    'fatura_transportadora_uuid' => null,
                    'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
                [
                    'uuid' => CiotSeedHelper::ITEM_AD_UUID,
                    'valor' => 2000,
                    'data' => CiotSeedHelper::DATA_FIM.' 00:00:00',
                    'peso_chegada' => null,
                    'lancamento_beneficiario_status' => 'D',
                    'lancamento_status' => 'L',
                    'data_aprovacao' => null,
                    'saldo_residual' => 0,
                    'conferido' => false,
                    'valor_taxa_posto_transp' => 0,
                    'valor_taxa_transportadora' => 0,
                    'cnpj_cpf_beneficiario' => CiotSeedHelper::CONTRATANTE_CPF_CNPJ,
                    'token' => 'ciot-seed-ad',
                    'motivo_reprovacao_uuid' => null,
                    'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_AD,
                    'liberado' => true,
                    'complemento_uuid' => null,
                    'empresa_uuid' => $contratante['empresa_uuid'],
                    'transportadora_uuid' => $contratante['pessoa_uuid'],
                    'faturado_transportadora' => false,
                    'fatura_transportadora_uuid' => null,
                    'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
                [
                    'uuid' => CiotSeedHelper::ITEM_AD1_UUID,
                    'valor' => 563.7,
                    'data' => CiotSeedHelper::DATA_FIM.' 00:00:00',
                    'peso_chegada' => null,
                    'lancamento_beneficiario_status' => 'D',
                    'lancamento_status' => 'L',
                    'data_aprovacao' => null,
                    'saldo_residual' => 0,
                    'conferido' => false,
                    'valor_taxa_posto_transp' => 0,
                    'valor_taxa_transportadora' => 0,
                    'cnpj_cpf_beneficiario' => CiotSeedHelper::CONTRATANTE_CPF_CNPJ,
                    'token' => 'ciot-seed-ad1',
                    'motivo_reprovacao_uuid' => null,
                    'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_AD1,
                    'liberado' => true,
                    'complemento_uuid' => null,
                    'empresa_uuid' => $contratante['empresa_uuid'],
                    'transportadora_uuid' => $contratante['pessoa_uuid'],
                    'faturado_transportadora' => false,
                    'fatura_transportadora_uuid' => null,
                    'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
            ],
            ['uuid'],
            [
                'valor',
                'data',
                'peso_chegada',
                'lancamento_beneficiario_status',
                'lancamento_status',
                'data_aprovacao',
                'saldo_residual',
                'conferido',
                'valor_taxa_posto_transp',
                'valor_taxa_transportadora',
                'cnpj_cpf_beneficiario',
                'token',
                'motivo_reprovacao_uuid',
                'tipo_documento_uuid',
                'liberado',
                'complemento_uuid',
                'empresa_uuid',
                'transportadora_uuid',
                'faturado_transportadora',
                'fatura_transportadora_uuid',
                'lancamento_uuid',
                'updated_at',
            ]
        );

        $this->upsertByLancamentoUuid('lancamento.lancamento_detalhado_informacoes_saldo', [
            'recalcular_frete' => true,
            'aplicar_quebra' => true,
            'tipo_quebra' => 'T',
            'valor_estadia' => 0,
            'tolerancia' => 0.22,
            'outros' => 0,
            'valor_total_frete' => 8100,
            'peso_inicio' => 90000,
            'peso_final' => null,
            'valor_pedagio' => 63.7,
            'valor_acrescimo' => 0,
            'valor_adiantamentos' => 2563.7,
            'valor_total' => 8163.7,
            'valor_mercadoria' => 1000,
            'ppt_motorista' => 100,
            'ppt_empresa' => null,
            'icms' => 0,
            'gris' => 0,
            'irrf' => 0,
            'sest' => 0,
            'inss' => 0,
            'calculado_integracao' => true,
        ]);

        $this->upsertByLancamentoUuid('lancamento.lancamento_detalhado_rota', [
            'cidade_origem_uuid' => $origemUuid,
            'cidade_destino_uuid' => $destinoUuid,
            'distancia_km' => null,
        ]);

        $this->upsertByLancamentoUuid('lancamento.lancamento_detalhado_consignatario_expedidor', [
            'cpf_cnpj' => '72156267000183',
            'nome' => 'REMETENTE TESTE',
        ]);

        $this->upsertByLancamentoUuid('lancamento.lancamento_detalhado_consignatario_recebedor', [
            'cpf_cnpj' => '59542101000137',
            'nome' => 'TOMADOR TESTE',
        ]);

        DB::table('lancamento.lancamento_detalhado_produtos')->upsert(
            [[
                'uuid' => CiotSeedHelper::PRODUTO_ROW_UUID,
                'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                'ncm' => CiotSeedHelper::NCM,
                'created_at' => CiotSeedHelper::CREATED_AT,
                'updated_at' => $timestamp,
            ]],
            ['lancamento_uuid', 'ncm'],
            ['uuid', 'updated_at']
        );

        $this->upsertByLancamentoUuid('lancamento.lancamento_detalhado_periodo_viagem', [
            'inicio' => CiotSeedHelper::DATA_INICIO,
            'fim_previsto' => CiotSeedHelper::DATA_FIM,
            'fim_efetivo' => null,
            'cancelamento' => null,
        ]);

        $this->upsertByLancamentoUuid('lancamento.lancamento_detalhado_remetente', [
            'cpf_cnpj' => '72156267000183',
            'nome' => 'REMETENTE TESTE',
        ]);

        $this->upsertByLancamentoUuid('lancamento.lancamento_detalhado_destinatario', [
            'cpf_cnpj' => '29316596000468',
            'nome' => 'DESTINATARIO TESTE',
        ]);

        $this->upsertByLancamentoUuid('lancamento.lancamento_detalhado_beneficiario', [
            'tipo_beneficiario' => 'M',
        ]);

        $this->upsertByLancamentoUuid('lancamento.lancamento_detalhado_motorista', [
            'motorista_pessoa_uuid' => null,
            'cpf' => CiotSeedHelper::MOTORISTA_CPF,
            'nome' => CiotSeedHelper::MOTORISTA_NOME,
            'celular' => CiotSeedHelper::MOTORISTA_CELULAR,
        ]);

        $this->upsertByLancamentoUuid('lancamento.lancamento_detalhado_proprietario', [
            'proprietario_pessoa_uuid' => null,
            'cpf_cnpj' => '33759036000102',
            'nome' => 'FROTISTA TESTE',
        ]);

        $this->upsertByLancamentoUuid('lancamento.lancamento_detalhado_contratante', [
            'pessoa_uuid_transportadora' => $contratante['pessoa_uuid'],
        ]);

        DB::table('lancamento.lancamento_detalhado_documentos')->upsert(
            [
                [
                    'uuid' => CiotSeedHelper::DOCUMENTO_REFERENCIA_UUID,
                    'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                    'tipo_referencia' => 'DOCUMENTO',
                    'tipo' => 'CTE',
                    'numero' => CiotSeedHelper::DOCUMENTO_NUMERO,
                    'serie' => CiotSeedHelper::DOCUMENTO_SERIE,
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
                [
                    'uuid' => CiotSeedHelper::CIOT_REFERENCIA_UUID,
                    'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                    'tipo_referencia' => 'CIOT',
                    'tipo' => 'CIOT',
                    'numero' => CiotSeedHelper::CIOT_NUMERO,
                    'serie' => null,
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
                [
                    'uuid' => CiotSeedHelper::CTE_REFERENCIA_UUID,
                    'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                    'tipo_referencia' => 'CTE',
                    'tipo' => 'CTE',
                    'numero' => CiotSeedHelper::DOCUMENTO_NUMERO,
                    'serie' => CiotSeedHelper::DOCUMENTO_SERIE,
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
                [
                    'uuid' => CiotSeedHelper::NFE_REFERENCIA_UUID,
                    'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                    'tipo_referencia' => 'NFE',
                    'tipo' => 'NFE',
                    'numero' => CiotSeedHelper::DOCUMENTO_NUMERO,
                    'serie' => CiotSeedHelper::DOCUMENTO_SERIE,
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
            ],
            ['lancamento_uuid', 'tipo_referencia'],
            ['uuid', 'tipo', 'numero', 'serie', 'updated_at']
        );

        DB::table('lancamento.veiculo')->upsert(
            [
                [
                    'uuid' => CiotSeedHelper::VEICULO_CAVALO_UUID,
                    'placa' => CiotSeedHelper::CAVALO_PLACA,
                    'rntrc' => CiotSeedHelper::CONTRATANTE_RNTRC,
                    'tipo' => 'CAVALO',
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
                [
                    'uuid' => CiotSeedHelper::VEICULO_CARRETA_UUID,
                    'placa' => CiotSeedHelper::CARRETA_PLACA,
                    'rntrc' => CiotSeedHelper::CONTRATANTE_RNTRC,
                    'tipo' => 'CARRETA_1',
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
            ],
            ['placa', 'rntrc', 'tipo'],
            ['uuid', 'updated_at']
        );

        DB::table('lancamento.lancamento_detalhado_veiculo')->upsert(
            [
                [
                    'uuid' => CiotSeedHelper::DETALHE_VEICULO_CAVALO_UUID,
                    'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                    'veiculo_uuid' => CiotSeedHelper::VEICULO_CAVALO_UUID,
                    'veiculo_tipo' => 'CAVALO',
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
                [
                    'uuid' => CiotSeedHelper::DETALHE_VEICULO_CARRETA_UUID,
                    'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                    'veiculo_uuid' => CiotSeedHelper::VEICULO_CARRETA_UUID,
                    'veiculo_tipo' => 'CARRETA_1',
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
            ],
            ['lancamento_uuid', 'veiculo_tipo'],
            ['uuid', 'veiculo_uuid', 'updated_at']
        );

        DB::table('lancamento.lancamento_integracao')->upsert(
            [[
                'uuid' => CiotSeedHelper::INTEGRACAO_UUID,
                'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                'integracao_token_uuid' => null,
                'protocolo_integracao' => CiotSeedHelper::PROTOCOLO_ANTT,
                'tipo_operacao_integracao' => CiotSeedHelper::TIPO_OPERACAO,
                'payload_entrada_json' => json_encode($payloadEntrada, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'payload_resposta_json' => json_encode($payloadResposta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'status_operacional' => 'EMITIDO',
                'motivo_cancelamento' => null,
                'protocolo_antt_cancelamento' => null,
                'resposta_antt_cancelamento' => null,
                'cancelado_em' => null,
                'protocolo_antt_encerramento' => null,
                'dados_encerramento' => null,
                'resposta_antt_encerramento' => null,
                'encerrado_em' => null,
                'created_at' => CiotSeedHelper::CREATED_AT,
                'updated_at' => $timestamp,
            ]],
            ['lancamento_uuid'],
            [
                'uuid',
                'integracao_token_uuid',
                'protocolo_integracao',
                'tipo_operacao_integracao',
                'payload_entrada_json',
                'payload_resposta_json',
                'status_operacional',
                'motivo_cancelamento',
                'protocolo_antt_cancelamento',
                'resposta_antt_cancelamento',
                'cancelado_em',
                'protocolo_antt_encerramento',
                'dados_encerramento',
                'resposta_antt_encerramento',
                'encerrado_em',
                'updated_at',
            ]
        );

        $this->syncNumeroUnicoSequence();
    }

    private function ensureTiposDocumentoLiberados(): void
    {
        $timestamp = CiotSeedHelper::UPDATED_AT;

        DB::table('faturamento.tipo_documento_liberado')->upsert(
            [
                [
                    'uuid' => ConferenciaSeedHelper::uuid('ciot-seed-tipo-liberado-sd'),
                    'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_SD,
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
                [
                    'uuid' => ConferenciaSeedHelper::uuid('ciot-seed-tipo-liberado-ad'),
                    'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_AD,
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
                [
                    'uuid' => ConferenciaSeedHelper::uuid('ciot-seed-tipo-liberado-ad1'),
                    'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_AD1,
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => $timestamp,
                ],
            ],
            ['tipo_documento_uuid'],
            ['uuid', 'updated_at']
        );
    }

    private function cidadeUuidByIbge(int $codigo): string
    {
        $uuid = DB::table('public.cidades')
            ->where('ibge_cod', $codigo)
            ->whereNull('deleted_at')
            ->value('uuid');

        if (! is_string($uuid) || $uuid === '') {
            throw new RuntimeException("Cidade com codigo IBGE {$codigo} nao encontrada para o seed de CIOT.");
        }

        return $uuid;
    }

    private function ensureCitiesAreSeeded(): void
    {
        $requiredCodes = [CiotSeedHelper::ORIGEM_IBGE, CiotSeedHelper::DESTINO_IBGE];

        $existingCount = DB::table('public.cidades')
            ->whereIn('ibge_cod', $requiredCodes)
            ->whereNull('deleted_at')
            ->count();

        if ($existingCount === count($requiredCodes)) {
            return;
        }

        $this->call(CidadeSeeder::class);
    }

    /**
     * @return array{pessoa_uuid: string, empresa_uuid: string}
     */
    private function ensureContratanteContext(): array
    {
        $cpfCnpj = CiotSeedHelper::CONTRATANTE_CPF_CNPJ;
        $existingPessoa = DB::table('crm.pessoa')
            ->where('cpf_cnpj', $cpfCnpj)
            ->first(['uuid', 'nome', 'pf_pj']);

        $pessoaUuid = is_string($existingPessoa?->uuid ?? null) && $existingPessoa->uuid !== ''
            ? $existingPessoa->uuid
            : CiotSeedHelper::CONTRATANTE_PESSOA_UUID;

        if ($existingPessoa) {
            DB::table('crm.pessoa')
                ->where('uuid', $pessoaUuid)
                ->update([
                    'fornecedor' => true,
                    'transportadora' => true,
                    'empresa' => true,
                    'ativo' => true,
                    'deleted_at' => null,
                    'updated_at' => CiotSeedHelper::UPDATED_AT,
                ]);
        } else {
            DB::table('crm.pessoa')->upsert(
                [[
                    'uuid' => $pessoaUuid,
                    'internacional' => false,
                    'ruc' => null,
                    'cpf_cnpj' => $cpfCnpj,
                    'pf_pj' => 'PF',
                    'nome' => 'TRANSPORTADOR CIOT TESTE',
                    'cliente' => false,
                    'fornecedor' => true,
                    'frota' => false,
                    'motorista' => false,
                    'transportadora' => true,
                    'posto' => false,
                    'prospect' => false,
                    'socio' => false,
                    'empresa' => true,
                    'grupo_empresarial_uuid' => null,
                    'classificacao_uuid' => null,
                    'regiao_uuid' => null,
                    'ativo' => true,
                    'created_at' => CiotSeedHelper::CREATED_AT,
                    'updated_at' => CiotSeedHelper::UPDATED_AT,
                    'deleted_at' => null,
                ]],
                ['uuid'],
                [
                    'internacional',
                    'ruc',
                    'cpf_cnpj',
                    'pf_pj',
                    'nome',
                    'cliente',
                    'fornecedor',
                    'frota',
                    'motorista',
                    'transportadora',
                    'posto',
                    'prospect',
                    'socio',
                    'empresa',
                    'grupo_empresarial_uuid',
                    'classificacao_uuid',
                    'regiao_uuid',
                    'ativo',
                    'updated_at',
                    'deleted_at',
                ]
            );
        }

        $empresaUuid = $this->ensureEmpresaForPessoa($pessoaUuid);
        $this->ensureTransportadoraForPessoa($pessoaUuid);

        return [
            'pessoa_uuid' => $pessoaUuid,
            'empresa_uuid' => $empresaUuid,
        ];
    }

    private function ensureTransportadoraForPessoa(string $pessoaUuid): void
    {
        $transportadoraUuid = DB::table('crm.transportadora')
            ->where('pessoa_uuid', $pessoaUuid)
            ->value('uuid');

        if (! is_string($transportadoraUuid) || $transportadoraUuid === '') {
            $transportadoraUuid = CiotSeedHelper::uuid('faturamento.ciot.transportadora.'.$pessoaUuid);
        }

        DB::table('crm.transportadora')->upsert(
            [[
                'pessoa_uuid' => $pessoaUuid,
                'uuid' => $transportadoraUuid,
                'tms_uuid' => null,
                'rntrc' => CiotSeedHelper::CONTRATANTE_RNTRC,
                'separar_fatura' => false,
                'enviar_protocolo' => false,
                'created_at' => CiotSeedHelper::CREATED_AT,
                'updated_at' => CiotSeedHelper::UPDATED_AT,
                'tipo_validacao_link' => false,
                'tipo_validacao_telefone' => false,
                'tipo_validacao_email' => false,
                'validacao_link' => null,
                'validacao_telefone' => null,
                'validacao_email' => null,
            ]],
            ['pessoa_uuid'],
            [
                'uuid',
                'tms_uuid',
                'rntrc',
                'separar_fatura',
                'enviar_protocolo',
                'updated_at',
                'tipo_validacao_link',
                'tipo_validacao_telefone',
                'tipo_validacao_email',
                'validacao_link',
                'validacao_telefone',
                'validacao_email',
            ]
        );
    }

    private function ensureEmpresaForPessoa(string $pessoaUuid): string
    {
        $empresaUuid = DB::table('crm.empresa')
            ->where('pessoa_uuid', $pessoaUuid)
            ->value('uuid');

        if (! is_string($empresaUuid) || $empresaUuid === '') {
            $empresaUuid = CiotSeedHelper::uuid('faturamento.ciot.empresa.'.$pessoaUuid);
        }

        DB::table('crm.empresa')->upsert(
            [[
                'pessoa_uuid' => $pessoaUuid,
                'uuid' => $empresaUuid,
                'ativo' => true,
                'created_at' => CiotSeedHelper::CREATED_AT,
                'updated_at' => CiotSeedHelper::UPDATED_AT,
                'deleted_at' => null,
            ]],
            ['pessoa_uuid'],
            ['uuid', 'ativo', 'updated_at', 'deleted_at']
        );

        return $empresaUuid;
    }

    private function upsertByLancamentoUuid(string $table, array $values): void
    {
        DB::table($table)->upsert(
            [array_merge([
                'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
                'created_at' => CiotSeedHelper::CREATED_AT,
                'updated_at' => CiotSeedHelper::UPDATED_AT,
            ], $values)],
            ['lancamento_uuid'],
            array_merge(array_keys($values), ['updated_at'])
        );
    }

    private function syncNumeroUnicoSequence(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(sprintf(
            "SELECT setval('%s', COALESCE((SELECT MAX(numero_unico) FROM lancamento.lancamento), 0) + 1, false)",
            self::SEQUENCE
        ));
    }
}
