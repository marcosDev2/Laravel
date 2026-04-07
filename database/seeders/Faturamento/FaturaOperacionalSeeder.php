<?php

namespace Database\Seeders\Faturamento;

use Database\Seeders\Comercial\ComercialSeedHelper;
use Database\Seeders\Comercial\PlanoPagamentoSeeder;
use Database\Seeders\Comercial\TipoFaturamentoSeeder;
use Database\Seeders\Crm\EmpresaConferenciaSeeder;
use Database\Seeders\Crm\PessoaConferenciaSeeder;
use Database\Seeders\Crm\PessoaTransportadoraConferenciaSeeder;
use Database\Seeders\Crm\TransportadoraConferenciaSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FaturaOperacionalSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PessoaConferenciaSeeder::class,
            PessoaTransportadoraConferenciaSeeder::class,
            EmpresaConferenciaSeeder::class,
            TransportadoraConferenciaSeeder::class,
            TipoDocumentoSeeder::class,
            PlanoPagamentoSeeder::class,
            TipoFaturamentoSeeder::class,
        ]);

        $this->seedProdutoServicos();
        $this->seedParametrosFatura();
        $this->seedLancamentos();
        $this->seedLancamentoItens();
        $this->seedOperacoes();
    }

    private function seedProdutoServicos(): void
    {
        $now = now();
        $empresaPessoaUuid = ComercialSeedHelper::resolveEmpresaPessoaUuid();
        $hasCodigoColumn = Schema::hasColumn('comercial.produto_servicos', 'codigo');
        $hasDeletedAtColumn = Schema::hasColumn('comercial.produto_servicos', 'deleted_at');

        $rows = [
            [
                'uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                'nome' => 'CIOT',
                'ativo' => true,
                'empresa_uuid' => $empresaPessoaUuid,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => ConferenciaSeedHelper::PRODUTO_FRETE_DIGITAL,
                'nome' => 'FRETE DIGITAL',
                'ativo' => true,
                'empresa_uuid' => $empresaPessoaUuid,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
                'nome' => 'DOCUMENTO DE FRETE',
                'ativo' => true,
                'empresa_uuid' => $empresaPessoaUuid,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        if ($hasCodigoColumn) {
            $rows[0]['codigo'] = 'CIOT';
            $rows[1]['codigo'] = 'FRETE';
            $rows[2]['codigo'] = 'FRETE';
        }

        if ($hasDeletedAtColumn) {
            foreach ($rows as &$row) {
                $row['deleted_at'] = null;
            }
            unset($row);
        }

        $updateColumns = ['nome', 'ativo', 'empresa_uuid', 'updated_at'];

        if ($hasCodigoColumn) {
            $updateColumns[] = 'codigo';
        }

        if ($hasDeletedAtColumn) {
            $updateColumns[] = 'deleted_at';
        }

        DB::table('comercial.produto_servicos')->upsert(
            $rows,
            ['uuid'],
            $updateColumns
        );
    }

    private function seedParametrosFatura(): void
    {
        DB::table('faturamento.parametros_fatura')->upsert(
            [
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_EMISSAO),
                    'pessoa_uuid' => ConferenciaSeedHelper::BENEFICIARIO_A,
                    'plano_pagamento_uuid' => \Database\Seeders\Comercial\ComercialSeedHelper::uuid('comercial.plano_pagamento.30-dias'),
                    'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
                    'tipo_faturamento_uuid' => \Database\Seeders\Comercial\ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                    'taxa' => '2.50',
                    'ativo' => true,
                ],
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_CONSUMO),
                    'pessoa_uuid' => ConferenciaSeedHelper::BENEFICIARIO_B,
                    'plano_pagamento_uuid' => \Database\Seeders\Comercial\ComercialSeedHelper::uuid('comercial.plano_pagamento.30-60'),
                    'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                    'tipo_faturamento_uuid' => \Database\Seeders\Comercial\ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo'),
                    'taxa' => '3.75',
                    'ativo' => true,
                ],
            ],
            ['uuid'],
            [
                'pessoa_uuid',
                'plano_pagamento_uuid',
                'produto_servicos_uuid',
                'tipo_faturamento_uuid',
                'taxa',
                'ativo',
            ]
        );
    }

    private function seedLancamentos(): void
    {
        $now = now();

        DB::table('lancamento.lancamento')->upsert(
            [
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::LANCAMENTO_EMISSAO_1),
                    'numero_doc' => 'FAT-EMI-001',
                    'produto_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::LANCAMENTO_EMISSAO_2),
                    'numero_doc' => 'FAT-EMI-002',
                    'produto_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::LANCAMENTO_CONSUMO_1),
                    'numero_doc' => 'FAT-CON-001',
                    'produto_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::LANCAMENTO_CONSUMO_2),
                    'numero_doc' => 'FAT-CON-002',
                    'produto_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
            ['uuid'],
            ['numero_doc', 'produto_uuid', 'updated_at']
        );
    }

    private function seedLancamentoItens(): void
    {
        $now = now();
        $aprovadoEm = FaturaOperacionalSeedHelper::REFERENCIA_DATA . ' 09:00:00';

        DB::table('lancamento.lancamento_item')->upsert(
            [
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_EMISSAO_1),
                    'valor' => '1200.00',
                    'data' => '2026-04-04',
                    'peso_chegada' => '0.000',
                    'lancamento_beneficiario_status' => 'A',
                    'lancamento_status' => 'A',
                    'saldo_residual' => '1200.00',
                    'conferido' => true,
                    'valor_taxa_posto_transp' => '0.00',
                    'valor_taxa_transportadora' => '0.00',
                    'cnpj_cpf_beneficiario' => ConferenciaSeedHelper::CNPJ_A,
                    'token' => 'FAT-EMI-001-SD',
                    'motivo_reprovacao_uuid' => null,
                    'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_SD,
                    'complemento_uuid' => null,
                    'empresa_uuid' => ConferenciaSeedHelper::EMPRESA_A,
                    'transportadora_uuid' => ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_A,
                    'faturado_transportadora' => false,
                    'fatura_transportadora_uuid' => null,
                    'lancamento_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::LANCAMENTO_EMISSAO_1),
                    'data_aprovacao' => $aprovadoEm,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_EMISSAO_2),
                    'valor' => '800.00',
                    'data' => '2026-04-05',
                    'peso_chegada' => '0.000',
                    'lancamento_beneficiario_status' => 'A',
                    'lancamento_status' => 'A',
                    'saldo_residual' => '800.00',
                    'conferido' => true,
                    'valor_taxa_posto_transp' => '0.00',
                    'valor_taxa_transportadora' => '0.00',
                    'cnpj_cpf_beneficiario' => ConferenciaSeedHelper::CNPJ_A,
                    'token' => 'FAT-EMI-002-SD',
                    'motivo_reprovacao_uuid' => null,
                    'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_SD,
                    'complemento_uuid' => null,
                    'empresa_uuid' => ConferenciaSeedHelper::EMPRESA_A,
                    'transportadora_uuid' => ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_B,
                    'faturado_transportadora' => false,
                    'fatura_transportadora_uuid' => null,
                    'lancamento_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::LANCAMENTO_EMISSAO_2),
                    'data_aprovacao' => $aprovadoEm,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_CONSUMO_1),
                    'valor' => '650.00',
                    'data' => '2026-04-03',
                    'peso_chegada' => '0.000',
                    'lancamento_beneficiario_status' => 'A',
                    'lancamento_status' => 'A',
                    'saldo_residual' => '650.00',
                    'conferido' => true,
                    'valor_taxa_posto_transp' => '5.00',
                    'valor_taxa_transportadora' => '2.50',
                    'cnpj_cpf_beneficiario' => ConferenciaSeedHelper::CNPJ_B,
                    'token' => 'FAT-CON-001-AD',
                    'motivo_reprovacao_uuid' => null,
                    'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_AD,
                    'complemento_uuid' => null,
                    'empresa_uuid' => ConferenciaSeedHelper::EMPRESA_B,
                    'transportadora_uuid' => ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_C,
                    'faturado_transportadora' => false,
                    'fatura_transportadora_uuid' => null,
                    'lancamento_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::LANCAMENTO_CONSUMO_1),
                    'data_aprovacao' => $aprovadoEm,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_CONSUMO_2),
                    'valor' => '500.00',
                    'data' => '2026-04-05',
                    'peso_chegada' => '0.000',
                    'lancamento_beneficiario_status' => 'A',
                    'lancamento_status' => 'A',
                    'saldo_residual' => '500.00',
                    'conferido' => true,
                    'valor_taxa_posto_transp' => '5.00',
                    'valor_taxa_transportadora' => '2.50',
                    'cnpj_cpf_beneficiario' => ConferenciaSeedHelper::CNPJ_B,
                    'token' => 'FAT-CON-002-AD',
                    'motivo_reprovacao_uuid' => null,
                    'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_AD,
                    'complemento_uuid' => null,
                    'empresa_uuid' => ConferenciaSeedHelper::EMPRESA_B,
                    'transportadora_uuid' => ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_D,
                    'faturado_transportadora' => false,
                    'fatura_transportadora_uuid' => null,
                    'lancamento_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::LANCAMENTO_CONSUMO_2),
                    'data_aprovacao' => $aprovadoEm,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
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
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::OPERACAO_EMISSAO_1),
                    'valor_utilizado' => '450.00',
                    'valor_taxa_beneficiario' => '0.00',
                    'data_utilizacao' => FaturaOperacionalSeedHelper::REFERENCIA_DATA,
                    'faturado' => false,
                    'beneficiario_uuid' => ConferenciaSeedHelper::BENEFICIARIO_A,
                    'fatura_uuid' => null,
                    'lancamento_item_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_EMISSAO_1),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::OPERACAO_CONSUMO_1),
                    'valor_utilizado' => '650.00',
                    'valor_taxa_beneficiario' => '5.00',
                    'data_utilizacao' => FaturaOperacionalSeedHelper::REFERENCIA_DATA,
                    'faturado' => false,
                    'beneficiario_uuid' => ConferenciaSeedHelper::BENEFICIARIO_B,
                    'fatura_uuid' => null,
                    'lancamento_item_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_CONSUMO_1),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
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
}
