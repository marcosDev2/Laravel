<?php

namespace Database\Seeders\Faturamento;

use App\Enums\HistoricoTipo;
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
                'uuid' => ConferenciaSeedHelper::PRODUTO_FRETE_DIGITAL,
                'nome' => 'FRETE DIGITAL',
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
            $rows[2]['codigo'] = 'FRETE';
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

        DB::table('comercial.produto_servicos')->upsert(
            $rows,
            ['uuid'],
            $updateColumns
        );
    }

    private function seedParametrosFatura(): void
    {
        $emissaoConfig = $this->buildFinancialConfig('emissao');
        $consumoConfig = $this->buildFinancialConfig('consumo');

        DB::table('faturamento.parametros_fatura')->upsert(
            [
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_EMISSAO),
                    'pessoa_uuid' => ConferenciaSeedHelper::BENEFICIARIO_A,
                    'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
                    'tipo_faturamento_uuid' => \Database\Seeders\Comercial\ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                    'taxa' => '2.50',
                    'taxa_pagamento_agencia' => '1.25',
                    'historico_uuid_lancamento' => $emissaoConfig['historico_uuid_lancamento'],
                    'categoria_financeira_uuid_lancamento' => $emissaoConfig['categoria_financeira_uuid_lancamento'],
                    'centro_custo_uuid_lancamento' => $emissaoConfig['centro_custo_uuid_lancamento'],
                    'conta_fluxo_uuid_lancamento' => $emissaoConfig['conta_fluxo_uuid_lancamento'],
                    'historico_uuid_consumo' => $emissaoConfig['historico_uuid_consumo'],
                    'categoria_financeira_uuid_consumo' => $emissaoConfig['categoria_financeira_uuid_consumo'],
                    'centro_custo_uuid_consumo' => $emissaoConfig['centro_custo_uuid_consumo'],
                    'conta_fluxo_uuid_consumo' => $emissaoConfig['conta_fluxo_uuid_consumo'],
                    'ativo' => true,
                ],
                [
                    'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_CONSUMO),
                    'pessoa_uuid' => ConferenciaSeedHelper::BENEFICIARIO_B,
                    'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                    'tipo_faturamento_uuid' => \Database\Seeders\Comercial\ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo'),
                    'taxa' => '3.75',
                    'taxa_pagamento_agencia' => '1.80',
                    'historico_uuid_lancamento' => $consumoConfig['historico_uuid_lancamento'],
                    'categoria_financeira_uuid_lancamento' => $consumoConfig['categoria_financeira_uuid_lancamento'],
                    'centro_custo_uuid_lancamento' => $consumoConfig['centro_custo_uuid_lancamento'],
                    'conta_fluxo_uuid_lancamento' => $consumoConfig['conta_fluxo_uuid_lancamento'],
                    'historico_uuid_consumo' => $consumoConfig['historico_uuid_consumo'],
                    'categoria_financeira_uuid_consumo' => $consumoConfig['categoria_financeira_uuid_consumo'],
                    'centro_custo_uuid_consumo' => $consumoConfig['centro_custo_uuid_consumo'],
                    'conta_fluxo_uuid_consumo' => $consumoConfig['conta_fluxo_uuid_consumo'],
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
        foreach (['emissao', 'consumo'] as $prefix) {
            $this->upsertHistoricoFinanceiro("{$prefix}.historico.lancamento", HistoricoTipo::ENTRADA);
            $this->upsertHistoricoFinanceiro("{$prefix}.historico.consumo", HistoricoTipo::SAIDA);
            $this->upsertCategoriaFinanceira(
                "{$prefix}.categoria.lancamento",
                "faturamento.operacional.financeiro.{$prefix}.historico.lancamento",
                HistoricoTipo::ENTRADA
            );
            $this->upsertCategoriaFinanceira(
                "{$prefix}.categoria.consumo",
                "faturamento.operacional.financeiro.{$prefix}.historico.consumo",
                HistoricoTipo::SAIDA
            );
            $this->upsertCentroCusto($prefix);
            $this->upsertContaFluxo($prefix);
        }
    }

    /**
     * @return array<string, string>
     */
    private function buildFinancialConfig(string $prefix): array
    {
        return [
            'historico_uuid_lancamento' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$prefix}.historico.lancamento"),
            'categoria_financeira_uuid_lancamento' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$prefix}.categoria.lancamento"),
            'centro_custo_uuid_lancamento' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$prefix}.centro"),
            'conta_fluxo_uuid_lancamento' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$prefix}.conta"),
            'historico_uuid_consumo' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$prefix}.historico.consumo"),
            'categoria_financeira_uuid_consumo' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$prefix}.categoria.consumo"),
            'centro_custo_uuid_consumo' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$prefix}.centro"),
            'conta_fluxo_uuid_consumo' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$prefix}.conta"),
        ];
    }

    private function upsertHistoricoFinanceiro(string $seed, HistoricoTipo $tipo): void
    {
        $now = now();

        DB::table('controladoria.historico')->upsert(
            [[
                'uuid' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$seed}"),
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
                'uuid' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$seed}"),
                'historico_uuid' => FaturaOperacionalSeedHelper::uuid($historicoSeed),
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
                'uuid' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$prefix}.centro"),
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
                'uuid' => FaturaOperacionalSeedHelper::uuid("faturamento.operacional.financeiro.{$prefix}.conta"),
                'natureza_da_conta' => 1,
                'indice' => $prefix === 'emissao' ? '9.001' : '9.002',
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

    private function seedLancamentos(): void
    {
        $now = now();
        $rows = [];

        for ($index = 1; $index <= FaturaOperacionalSeedHelper::TOTAL_ITENS_EMISSAO; $index++) {
            $rows[] = [
                'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::lancamentoEmissaoSeed($index)),
                'numero_doc' => sprintf('FAT-EMI-%03d', $index),
                'produto_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        for ($index = 1; $index <= FaturaOperacionalSeedHelper::TOTAL_ITENS_CONSUMO; $index++) {
            $rows[] = [
                'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::lancamentoConsumoSeed($index)),
                'numero_doc' => sprintf('FAT-CON-%03d', $index),
                'produto_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('lancamento.lancamento')->upsert(
            $rows,
            ['uuid'],
            ['numero_doc', 'produto_uuid', 'updated_at']
        );
    }

    private function seedLancamentoItens(): void
    {
        $now = now();
        $aprovadoEm = FaturaOperacionalSeedHelper::REFERENCIA_DATA . ' 09:00:00';
        $rows = [];

        for ($index = 1; $index <= FaturaOperacionalSeedHelper::TOTAL_ITENS_EMISSAO; $index++) {
            $rows[] = $this->buildEmissaoItemPayload($index, $now, $aprovadoEm);
        }

        for ($index = 1; $index <= FaturaOperacionalSeedHelper::TOTAL_ITENS_CONSUMO; $index++) {
            $rows[] = $this->buildConsumoItemPayload($index, $now, $aprovadoEm);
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
        $rows = [];

        for ($index = 1; $index <= FaturaOperacionalSeedHelper::TOTAL_OPERACOES_EMISSAO; $index++) {
            $rows[] = $this->buildEmissaoOperacaoPayload($index, $now);
        }

        for ($index = 1; $index <= FaturaOperacionalSeedHelper::TOTAL_OPERACOES_CONSUMO; $index++) {
            $rows[] = $this->buildConsumoOperacaoPayload($index, $now);
        }

        DB::table('lancamento.operacoes')->upsert(
            $rows,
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

    private function buildEmissaoItemPayload(int $index, mixed $now, string $aprovadoEm): array
    {
        $transportadoras = [
            ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_A,
            ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_B,
            ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_C,
            ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_D,
        ];

        return [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::itemEmissaoSeed($index)),
            'valor' => $this->resolveEmissaoItemValor($index),
            'data' => $this->resolveEmissaoItemData($index),
            'peso_chegada' => '0.000',
            'lancamento_beneficiario_status' => 'A',
            'lancamento_status' => 'A',
            'saldo_residual' => $this->resolveEmissaoItemValor($index),
            'conferido' => true,
            'valor_taxa_posto_transp' => '0.00',
            'valor_taxa_transportadora' => '0.00',
            'cnpj_cpf_beneficiario' => ConferenciaSeedHelper::CNPJ_A,
            'token' => sprintf('FAT-EMI-%03d-SD', $index),
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_SD,
            'complemento_uuid' => null,
            'empresa_uuid' => ConferenciaSeedHelper::EMPRESA_A,
            'transportadora_uuid' => $transportadoras[($index - 1) % count($transportadoras)],
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::lancamentoEmissaoSeed($index)),
            'data_aprovacao' => $aprovadoEm,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function buildConsumoItemPayload(int $index, mixed $now, string $aprovadoEm): array
    {
        $transportadoras = [
            ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_C,
            ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_D,
            ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_A,
            ConferenciaSeedHelper::TRANSPORTADORA_EMPRESA_B,
        ];

        return [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::itemConsumoSeed($index)),
            'valor' => $this->resolveConsumoItemValor($index),
            'data' => $this->resolveConsumoItemData($index),
            'peso_chegada' => '0.000',
            'lancamento_beneficiario_status' => 'A',
            'lancamento_status' => 'A',
            'saldo_residual' => $this->resolveConsumoItemValor($index),
            'conferido' => true,
            'valor_taxa_posto_transp' => '5.00',
            'valor_taxa_transportadora' => '2.50',
            'cnpj_cpf_beneficiario' => ConferenciaSeedHelper::CNPJ_B,
            'token' => sprintf('FAT-CON-%03d-AD', $index),
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_AD,
            'complemento_uuid' => null,
            'empresa_uuid' => ConferenciaSeedHelper::EMPRESA_B,
            'transportadora_uuid' => $transportadoras[($index - 1) % count($transportadoras)],
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::lancamentoConsumoSeed($index)),
            'data_aprovacao' => $aprovadoEm,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function buildEmissaoOperacaoPayload(int $index, mixed $now): array
    {
        return [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::operacaoEmissaoSeed($index)),
            'valor_utilizado' => $this->resolveEmissaoOperacaoValor($index),
            'valor_taxa_beneficiario' => '0.00',
            'data_utilizacao' => FaturaOperacionalSeedHelper::REFERENCIA_DATA,
            'faturado' => false,
            'beneficiario_uuid' => ConferenciaSeedHelper::BENEFICIARIO_A,
            'fatura_uuid' => null,
            'lancamento_item_uuid' => FaturaOperacionalSeedHelper::uuid(
                FaturaOperacionalSeedHelper::itemEmissaoSeed($this->resolveEmissaoOperacaoItemIndex($index))
            ),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function buildConsumoOperacaoPayload(int $index, mixed $now): array
    {
        $itemIndex = $this->resolveConsumoOperacaoItemIndex($index);

        return [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::operacaoConsumoSeed($index)),
            'valor_utilizado' => $this->resolveConsumoItemValor($itemIndex),
            'valor_taxa_beneficiario' => '5.00',
            'data_utilizacao' => FaturaOperacionalSeedHelper::REFERENCIA_DATA,
            'faturado' => false,
            'beneficiario_uuid' => ConferenciaSeedHelper::BENEFICIARIO_B,
            'fatura_uuid' => null,
            'lancamento_item_uuid' => FaturaOperacionalSeedHelper::uuid(
                FaturaOperacionalSeedHelper::itemConsumoSeed($itemIndex)
            ),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function resolveEmissaoItemValor(int $index): string
    {
        return match ($index) {
            1 => '1200.00',
            2 => '800.00',
            default => number_format(200 + ($index * 50), 2, '.', ''),
        };
    }

    private function resolveConsumoItemValor(int $index): string
    {
        return match ($index) {
            1 => '650.00',
            2 => '500.00',
            default => number_format(180 + ($index * 40), 2, '.', ''),
        };
    }

    private function resolveEmissaoItemData(int $index): string
    {
        return match ($index) {
            1 => '2026-04-04',
            2 => '2026-04-05',
            default => sprintf('2026-04-0%d', (($index - 3) % 5) + 1),
        };
    }

    private function resolveConsumoItemData(int $index): string
    {
        return match ($index) {
            1 => '2026-04-03',
            2 => '2026-04-05',
            default => sprintf('2026-04-0%d', (($index - 2) % 5) + 1),
        };
    }

    private function resolveEmissaoOperacaoItemIndex(int $index): int
    {
        return [1, 3, 4, 5, 6, 7][$index - 1];
    }

    private function resolveConsumoOperacaoItemIndex(int $index): int
    {
        return [1, 3, 4, 5, 6, 7, 8][$index - 1];
    }

    private function resolveEmissaoOperacaoValor(int $index): string
    {
        return match ($index) {
            1 => '450.00',
            default => number_format(100 + ($index * 25), 2, '.', ''),
        };
    }
}
