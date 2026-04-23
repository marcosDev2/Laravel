<?php

namespace Database\Seeders\Faturamento;

use App\Enums\HistoricoTipo;
use Database\Seeders\Comercial\PlanoPagamentoSeeder;
use Database\Seeders\Comercial\TipoFaturamentoSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FaturaTransportadoraPostoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            TipoDocumentoSeeder::class,
            PlanoPagamentoSeeder::class,
            TipoFaturamentoSeeder::class,
        ]);

        $this->seedProdutoServicos();
        $this->seedPessoas();
        $this->seedEmpresas();
        $this->seedTransportadora();
        $this->seedPosto();
        $this->seedFinancialDefaults();
        $this->seedParametrosFatura();
        $this->seedLancamentos();
        $this->seedLancamentoItens();
        $this->seedOperacoes();
    }

    private function seedProdutoServicos(): void
    {
        $now = now();
        $hasCodigoColumn = Schema::hasColumn('comercial.produto_servicos', 'codigo');
        $hasDeletedAtColumn = Schema::hasColumn('comercial.produto_servicos', 'deleted_at');

        $rows = [
            [
                'uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                'nome' => 'CIOT',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
                'nome' => 'DOCUMENTO DE FRETE',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        if ($hasCodigoColumn) {
            $rows[0]['codigo'] = 'CIOT';
            $rows[1]['codigo'] = 'FRETE';
        }

        if ($hasDeletedAtColumn) {
            foreach ($rows as &$row) {
                $row['deleted_at'] = null;
            }
            unset($row);
        }

        $updateColumns = ['nome', 'ativo', 'updated_at'];

        if ($hasCodigoColumn) {
            $updateColumns[] = 'codigo';
        }

        if ($hasDeletedAtColumn) {
            $updateColumns[] = 'deleted_at';
        }

        DB::table('comercial.produto_servicos')->upsert($rows, ['uuid'], $updateColumns);
    }

    private function seedPessoas(): void
    {
        $now = now();

        DB::table('crm.pessoa')->upsert(
            [
                [
                    'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_TRANSPORTADORA),
                    'internacional' => false,
                    'ruc' => null,
                    'cpf_cnpj' => '70345678000191',
                    'pf_pj' => 'PJ',
                    'nome' => 'ROTA CERRADO TRANSPORTES LTDA',
                    'cliente' => true,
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
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
                [
                    'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_POSTO),
                    'internacional' => false,
                    'ruc' => null,
                    'cpf_cnpj' => '81234567000104',
                    'pf_pj' => 'PJ',
                    'nome' => 'POSTO CHAPADAO COMBUSTIVEIS LTDA',
                    'cliente' => true,
                    'fornecedor' => true,
                    'frota' => false,
                    'motorista' => false,
                    'transportadora' => false,
                    'posto' => true,
                    'prospect' => false,
                    'socio' => false,
                    'empresa' => true,
                    'grupo_empresarial_uuid' => null,
                    'classificacao_uuid' => null,
                    'regiao_uuid' => null,
                    'ativo' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
            ],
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

    private function seedEmpresas(): void
    {
        $now = now();

        DB::table('crm.empresa')->upsert(
            [
                [
                    'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::EMPRESA_TRANSPORTADORA),
                    'pessoa_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_TRANSPORTADORA),
                    'ativo' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
                [
                    'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::EMPRESA_POSTO),
                    'pessoa_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_POSTO),
                    'ativo' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
            ],
            ['uuid'],
            ['pessoa_uuid', 'ativo', 'updated_at', 'deleted_at']
        );
    }

    private function seedTransportadora(): void
    {
        $now = now();

        DB::table('crm.transportadora')->upsert(
            [[
                'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::TRANSPORTADORA),
                'pessoa_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_TRANSPORTADORA),
                'tms_uuid' => null,
                'rntrc' => '554433221',
                'separar_fatura' => false,
                'enviar_protocolo' => false,
                'tipo_validacao_link' => false,
                'tipo_validacao_telefone' => false,
                'tipo_validacao_email' => false,
                'validacao_link' => null,
                'validacao_telefone' => null,
                'validacao_email' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['pessoa_uuid'],
            [
                'uuid',
                'tms_uuid',
                'rntrc',
                'separar_fatura',
                'enviar_protocolo',
                'tipo_validacao_link',
                'tipo_validacao_telefone',
                'tipo_validacao_email',
                'validacao_link',
                'validacao_telefone',
                'validacao_email',
                'updated_at',
            ]
        );
    }

    private function seedPosto(): void
    {
        $now = now();

        DB::table('crm.posto')->upsert(
            [[
                'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::POSTO),
                'pessoa_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_POSTO),
                'rede_uuid' => null,
                'bandeira_uuid' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['pessoa_uuid'],
            ['uuid', 'rede_uuid', 'bandeira_uuid', 'updated_at']
        );
    }

    private function seedParametrosFatura(): void
    {
        $transportadoraConfig = $this->buildFinancialConfig('transportadora');
        $postoConfig = $this->buildFinancialConfig('posto');

        DB::table('faturamento.parametros_fatura')->upsert(
            [
                [
                    'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PARAMETRO_TRANSPORTADORA),
                    'pessoa_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_TRANSPORTADORA),
                    'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
                    'tipo_faturamento_uuid' => FaturaTransportadoraPostoSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                    'taxa' => '2.00',
                    'taxa_pagamento_agencia' => '1.00',
                    'historico_uuid_lancamento' => $transportadoraConfig['historico_uuid_lancamento'],
                    'categoria_financeira_uuid_lancamento' => $transportadoraConfig['categoria_financeira_uuid_lancamento'],
                    'centro_custo_uuid_lancamento' => $transportadoraConfig['centro_custo_uuid_lancamento'],
                    'conta_fluxo_uuid_lancamento' => $transportadoraConfig['conta_fluxo_uuid_lancamento'],
                    'historico_uuid_consumo' => $transportadoraConfig['historico_uuid_consumo'],
                    'categoria_financeira_uuid_consumo' => $transportadoraConfig['categoria_financeira_uuid_consumo'],
                    'centro_custo_uuid_consumo' => $transportadoraConfig['centro_custo_uuid_consumo'],
                    'conta_fluxo_uuid_consumo' => $transportadoraConfig['conta_fluxo_uuid_consumo'],
                    'ativo' => true,
                ],
                [
                    'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PARAMETRO_POSTO),
                    'pessoa_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_POSTO),
                    'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                    'tipo_faturamento_uuid' => FaturaTransportadoraPostoSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo'),
                    'taxa' => '4.00',
                    'taxa_pagamento_agencia' => '1.50',
                    'historico_uuid_lancamento' => $postoConfig['historico_uuid_lancamento'],
                    'categoria_financeira_uuid_lancamento' => $postoConfig['categoria_financeira_uuid_lancamento'],
                    'centro_custo_uuid_lancamento' => $postoConfig['centro_custo_uuid_lancamento'],
                    'conta_fluxo_uuid_lancamento' => $postoConfig['conta_fluxo_uuid_lancamento'],
                    'historico_uuid_consumo' => $postoConfig['historico_uuid_consumo'],
                    'categoria_financeira_uuid_consumo' => $postoConfig['categoria_financeira_uuid_consumo'],
                    'centro_custo_uuid_consumo' => $postoConfig['centro_custo_uuid_consumo'],
                    'conta_fluxo_uuid_consumo' => $postoConfig['conta_fluxo_uuid_consumo'],
                    'ativo' => true,
                ],
            ],
            ['uuid'],
            [
                'pessoa_uuid',
                'produto_servicos_uuid',
                'tipo_faturamento_uuid',
                'taxa',
                'taxa_pagamento_agencia',
                'historico_uuid_lancamento',
                'categoria_financeira_uuid_lancamento',
                'centro_custo_uuid_lancamento',
                'conta_fluxo_uuid_lancamento',
                'historico_uuid_consumo',
                'categoria_financeira_uuid_consumo',
                'centro_custo_uuid_consumo',
                'conta_fluxo_uuid_consumo',
                'ativo',
            ]
        );
    }

    private function seedFinancialDefaults(): void
    {
        foreach (['transportadora', 'posto'] as $prefix) {
            $this->upsertHistoricoFinanceiro("{$prefix}.historico.lancamento", HistoricoTipo::ENTRADA);
            $this->upsertHistoricoFinanceiro("{$prefix}.historico.consumo", HistoricoTipo::SAIDA);
            $this->upsertCategoriaFinanceira(
                "{$prefix}.categoria.lancamento",
                "faturamento.transportadora_posto.financeiro.{$prefix}.historico.lancamento",
                HistoricoTipo::ENTRADA
            );
            $this->upsertCategoriaFinanceira(
                "{$prefix}.categoria.consumo",
                "faturamento.transportadora_posto.financeiro.{$prefix}.historico.consumo",
                HistoricoTipo::SAIDA
            );
            $this->upsertCentroCusto($prefix);
            $this->upsertContaFluxo($prefix);
        }
    }

    private function seedLancamentos(): void
    {
        $now = now();
        $rows = [];

        for ($index = 1; $index <= 4; $index++) {
            $rows[] = [
                'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::lancamentoTransportadoraSeed($index)),
                'numero_doc' => sprintf('TRANS-LAN-%03d', $index),
                'produto_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        for ($index = 1; $index <= 3; $index++) {
            $rows[] = [
                'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::lancamentoPostoSeed($index)),
                'numero_doc' => sprintf('POSTO-CON-%03d', $index),
                'produto_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('lancamento.lancamento')->upsert($rows, ['uuid'], ['numero_doc', 'produto_uuid', 'updated_at']);
    }

    private function seedLancamentoItens(): void
    {
        $now = now();
        $aprovadoEm = FaturaTransportadoraPostoSeedHelper::REFERENCIA_DATA.' 09:00:00';
        $rows = [];

        for ($index = 1; $index <= 4; $index++) {
            $rows[] = $this->buildTransportadoraItemPayload($index, $now, $aprovadoEm);
        }

        for ($index = 1; $index <= 3; $index++) {
            $rows[] = $this->buildPostoItemPayload($index, $now, $aprovadoEm);
        }

        DB::table('lancamento.lancamento_item')->upsert(
            $rows,
            ['uuid'],
            [
                'valor',
                'data',
                'lancamento_beneficiario_status',
                'lancamento_status',
                'saldo_residual',
                'conferido',
                'valor_taxa_posto_transp',
                'valor_taxa_transportadora',
                'cnpj_cpf_beneficiario',
                'token',
                'motivo_reprovacao_uuid',
                'tipo_documento_uuid',
                'complemento_uuid',
                'empresa_uuid',
                'transportadora_uuid',
                'faturado_transportadora',
                'fatura_transportadora_uuid',
                'lancamento_uuid',
                'data_aprovacao',
                'updated_at',
            ]
        );
    }

    private function seedOperacoes(): void
    {
        $now = now();

        DB::table('lancamento.operacoes')->upsert(
            [
                $this->buildTransportadoraOperacaoPayload(1, '40.00', 1, $now),
                $this->buildTransportadoraOperacaoPayload(2, '60.00', 3, $now),
                $this->buildPostoOperacaoPayload(1, '120.00', 1, $now),
                $this->buildPostoOperacaoPayload(2, '180.00', 2, $now),
            ],
            ['uuid'],
            [
                'valor_utilizado',
                'valor_taxa_beneficiario',
                'data_utilizacao',
                'faturado',
                'beneficiario_uuid',
                'fatura_uuid',
                'lancamento_item_uuid',
                'updated_at',
            ]
        );
    }

    private function buildTransportadoraItemPayload(int $index, mixed $now, string $aprovadoEm): array
    {
        $valores = [1 => '100.00', 2 => '150.00', 3 => '200.00', 4 => '250.00'];
        $datas = [1 => '2026-04-20', 2 => '2026-04-21', 3 => '2026-04-22', 4 => '2026-04-23'];
        $pessoaTransportadoraUuid = FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_TRANSPORTADORA);

        return [
            'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::itemTransportadoraSeed($index)),
            'valor' => $valores[$index],
            'data' => $datas[$index],
            'peso_chegada' => '0.000',
            'lancamento_beneficiario_status' => 'A',
            'lancamento_status' => 'A',
            'saldo_residual' => $valores[$index],
            'conferido' => true,
            'valor_taxa_posto_transp' => '0.00',
            'valor_taxa_transportadora' => '0.00',
            'cnpj_cpf_beneficiario' => '70345678000191',
            'token' => sprintf('TP-LAN-%03d', $index),
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_SD,
            'complemento_uuid' => null,
            'empresa_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::EMPRESA_TRANSPORTADORA),
            'transportadora_uuid' => $pessoaTransportadoraUuid,
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::lancamentoTransportadoraSeed($index)),
            'data_aprovacao' => $aprovadoEm,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function buildPostoItemPayload(int $index, mixed $now, string $aprovadoEm): array
    {
        $valores = [1 => '300.00', 2 => '350.00', 3 => '400.00'];
        $datas = [1 => '2026-04-20', 2 => '2026-04-21', 3 => '2026-04-22'];

        return [
            'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::itemPostoSeed($index)),
            'valor' => $valores[$index],
            'data' => $datas[$index],
            'peso_chegada' => '0.000',
            'lancamento_beneficiario_status' => 'A',
            'lancamento_status' => 'A',
            'saldo_residual' => $valores[$index],
            'conferido' => true,
            'valor_taxa_posto_transp' => '3.00',
            'valor_taxa_transportadora' => '1.50',
            'cnpj_cpf_beneficiario' => '81234567000104',
            'token' => sprintf('PT-CON-%03d', $index),
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_AD,
            'complemento_uuid' => null,
            'empresa_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::EMPRESA_POSTO),
            'transportadora_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_TRANSPORTADORA),
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::lancamentoPostoSeed($index)),
            'data_aprovacao' => $aprovadoEm,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function buildTransportadoraOperacaoPayload(int $index, string $valor, int $itemIndex, mixed $now): array
    {
        return [
            'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::operacaoTransportadoraSeed($index)),
            'valor_utilizado' => $valor,
            'valor_taxa_beneficiario' => '0.00',
            'data_utilizacao' => FaturaTransportadoraPostoSeedHelper::REFERENCIA_DATA,
            'faturado' => false,
            'beneficiario_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_TRANSPORTADORA),
            'fatura_uuid' => null,
            'lancamento_item_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::itemTransportadoraSeed($itemIndex)),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function buildPostoOperacaoPayload(int $index, string $valor, int $itemIndex, mixed $now): array
    {
        return [
            'uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::operacaoPostoSeed($index)),
            'valor_utilizado' => $valor,
            'valor_taxa_beneficiario' => '0.00',
            'data_utilizacao' => FaturaTransportadoraPostoSeedHelper::REFERENCIA_DATA,
            'faturado' => false,
            'beneficiario_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_POSTO),
            'fatura_uuid' => null,
            'lancamento_item_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::itemPostoSeed($itemIndex)),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function upsertHistoricoFinanceiro(string $seed, HistoricoTipo $tipo): void
    {
        $now = now();

        DB::table('controladoria.historico')->upsert(
            [[
                'uuid' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$seed}"),
                'tipo' => $tipo->value,
                'descricao' => 'HISTORICO '.strtoupper(str_replace('.', ' ', $seed)),
                'conta_debito_uuid' => null,
                'conta_credito_uuid' => null,
                'created_by' => null,
                'ativo' => true,
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['uuid'],
            ['tipo', 'descricao', 'ativo', 'deleted_at', 'updated_at']
        );
    }

    private function upsertCategoriaFinanceira(string $seed, string $historicoSeed, HistoricoTipo $tipo): void
    {
        $now = now();

        DB::table('controladoria.financeiro_categoria')->upsert(
            [[
                'uuid' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$seed}"),
                'historico_uuid' => FaturaTransportadoraPostoSeedHelper::uuid($historicoSeed),
                'descricao' => 'CATEGORIA '.strtoupper(str_replace('.', ' ', $seed)),
                'tipo' => $tipo->value,
                'ativo' => true,
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['uuid'],
            ['historico_uuid', 'descricao', 'tipo', 'ativo', 'deleted_at', 'updated_at']
        );
    }

    private function upsertCentroCusto(string $prefix): void
    {
        $now = now();

        DB::table('controladoria.centro_de_custo')->upsert(
            [[
                'uuid' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$prefix}.centro"),
                'descricao' => 'CENTRO '.strtoupper($prefix),
                'ativo' => true,
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['uuid'],
            ['descricao', 'ativo', 'deleted_at', 'updated_at']
        );
    }

    private function upsertContaFluxo(string $prefix): void
    {
        $now = now();

        DB::table('controladoria.plano_de_contas')->upsert(
            [[
                'uuid' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$prefix}.conta"),
                'natureza_da_conta' => 1,
                'indice' => $prefix === 'transportadora' ? '9.101' : '9.102',
                'descricao' => 'CONTA '.strtoupper($prefix),
                'conta_sintetica' => false,
                'conta_fluxo' => true,
                'conta_bancaria' => false,
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['uuid'],
            ['natureza_da_conta', 'indice', 'descricao', 'conta_sintetica', 'conta_fluxo', 'conta_bancaria', 'deleted_at', 'updated_at']
        );
    }

    /**
     * @return array<string, string>
     */
    private function buildFinancialConfig(string $prefix): array
    {
        return [
            'historico_uuid_lancamento' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$prefix}.historico.lancamento"),
            'categoria_financeira_uuid_lancamento' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$prefix}.categoria.lancamento"),
            'centro_custo_uuid_lancamento' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$prefix}.centro"),
            'conta_fluxo_uuid_lancamento' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$prefix}.conta"),
            'historico_uuid_consumo' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$prefix}.historico.consumo"),
            'categoria_financeira_uuid_consumo' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$prefix}.categoria.consumo"),
            'centro_custo_uuid_consumo' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$prefix}.centro"),
            'conta_fluxo_uuid_consumo' => FaturaTransportadoraPostoSeedHelper::uuid("faturamento.transportadora_posto.financeiro.{$prefix}.conta"),
        ];
    }
}
