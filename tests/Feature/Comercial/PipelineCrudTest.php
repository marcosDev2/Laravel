<?php

namespace Tests\Feature\Comercial;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PipelineCrudTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_store_creates_pipeline_in_funil_1_and_registers_initial_transacao(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaElegivel();
        $canalUuid = $this->createCanalOrigem();
        $consultorUuid = $this->createConsultorVenda();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines', [
            'pessoa_uuid' => $pessoaUuid,
            'nome_contato' => ' Joao Comercial ',
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.funil', 1)
            ->assertJsonPath('data.nome_contato', 'JOAO COMERCIAL')
            ->assertJsonPath('data.total_produtos', 0);

        $pipelineUuid = $response->json('data.uuid');

        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'funil' => 1,
            'nome_contato' => 'JOAO COMERCIAL',
            'pessoa_uuid' => $pessoaUuid,
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
        ]);

        $this->assertDatabaseHas('comercial.transacoes_funil', [
            'pipeline_uuid' => $pipelineUuid,
            'funil' => 1,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_log', [
            'pipeline_uuid' => $pipelineUuid,
            'usuario_uuid' => $user->uuid,
            'acao' => 'create',
            'entidade' => 'pipeline',
        ]);
    }

    public function test_store_returns_422_for_ineligible_pessoa(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaNaoElegivel();
        $canalUuid = $this->createCanalOrigem();
        $consultorUuid = $this->createConsultorVenda();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines', [
            'pessoa_uuid' => $pessoaUuid,
            'nome_contato' => 'Contato',
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'A pessoa informada precisa estar ativa e ser posto ou transportadora.');
    }

    public function test_index_returns_paginated_summary(): void
    {
        $pessoaUuid = $this->createPessoaElegivel();
        $canalUuid = $this->createCanalOrigem();
        $consultorUuid = $this->createConsultorVenda();
        $now = now();

        DB::table('comercial.pipeline')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $pessoaUuid,
                'canal_origem_uuid' => $canalUuid,
                'consultor_venda_uuid' => $consultorUuid,
                'funil' => 1,
                'nome_contato' => 'ALFA',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $pessoaUuid,
                'canal_origem_uuid' => $canalUuid,
                'consultor_venda_uuid' => $consultorUuid,
                'funil' => 2,
                'nome_contato' => 'BETA',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/pipelines?funil=2');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta'])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome_contato', 'BETA')
            ->assertJsonPath('data.0.funil', 2);
    }

    public function test_update_returns_422_when_pipeline_is_not_in_funil_2_or_4(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", []);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'O pipeline nao pode ser alterado neste funil.');
    }

    public function test_funil_2_syncs_produtos_and_soft_deletes_omitted_items(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);

        $empresaUuid = $this->createEmpresa();
        $produtoA = $this->createProdutoServico($empresaUuid, 'PRODUTO A');
        $produtoB = $this->createProdutoServico($empresaUuid, 'PRODUTO B');
        $planoUuid = $this->createPlanoPagamento();
        $tipoFaturamentoUuid = $this->createTipoFaturamento();

        $firstResponse = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'produtos' => [
                [
                    'produto_servicos_uuid' => $produtoA,
                    'detalhe' => [
                        'plano_pagamento_uuid' => $planoUuid,
                        'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
                        'taxa' => 5.25,
                    ],
                ],
                [
                    'produto_servicos_uuid' => $produtoB,
                    'detalhe' => [
                        'plano_pagamento_uuid' => $planoUuid,
                        'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
                        'taxa' => 7.50,
                    ],
                ],
            ],
        ]);

        $firstResponse->assertOk()
            ->assertJsonPath('data.total_produtos', 2)
            ->assertJsonCount(2, 'data.produtos');

        $produtoUuid = DB::table('comercial.pipeline_produto')
            ->where('pipeline_uuid', $pipelineUuid)
            ->where('produto_servicos_uuid', $produtoA)
            ->value('uuid');

        $secondResponse = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'produtos' => [
                [
                    'uuid' => $produtoUuid,
                    'produto_servicos_uuid' => $produtoA,
                    'detalhe' => [
                        'plano_pagamento_uuid' => $planoUuid,
                        'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
                        'taxa' => 9.90,
                    ],
                ],
            ],
        ]);

        $secondResponse->assertOk()
            ->assertJsonPath('data.total_produtos', 1)
            ->assertJsonCount(1, 'data.produtos')
            ->assertJsonPath('data.produtos.0.detalhe.taxa', '9.90');

        $this->assertSoftDeleted('comercial.pipeline_produto', [
            'pipeline_uuid' => $pipelineUuid,
            'produto_servicos_uuid' => $produtoB,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_log', [
            'pipeline_uuid' => $pipelineUuid,
            'entidade' => 'pipeline_produto',
            'acao' => 'delete',
        ]);
    }

    public function test_funil_4_updates_credit_analysis_and_auto_returns_to_funil_3_when_parecer_alterar_documentacao(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $response = $this->actingAs($user, 'sanctum')->put("/api/comercial/pipelines/{$pipelineUuid}", [
            'analise_financeira' => 'Fluxo de caixa aprovado',
            'parecer_juridico' => 'Sem restricoes documentais',
            'analise_risco' => 'Risco baixo',
            'observacoes_finais' => 'Ajustar documento social',
            'referencias_comerciais' => json_encode([
                [
                    'empresa' => 'Fornecedor X',
                    'nome' => 'Maria',
                    'telefone' => '65999999999',
                    'funcao' => 'Financeiro',
                ],
            ], JSON_UNESCAPED_UNICODE),
            'parecer_alta_direcao' => json_encode([
                'parecer' => 'ALTERAR',
                'motivo_alterar' => 'ALTERACAO_DOCUMENTACAO',
            ], JSON_UNESCAPED_UNICODE),
            'anexos_analise_financeira' => [
                UploadedFile::fake()->create('analise.pdf', 50, 'application/pdf'),
            ],
            'anexos_parecer_juridico' => [
                UploadedFile::fake()->create('juridico.pdf', 50, 'application/pdf'),
            ],
            'anexos_analise_risco' => [
                UploadedFile::fake()->create('risco.pdf', 50, 'application/pdf'),
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.funil', 3)
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.parecer', 'ALTERAR')
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.motivo_alterar', 'ALTERACAO_DOCUMENTACAO')
            ->assertJsonCount(1, 'data.analise_credito.referencias_comerciais')
            ->assertJsonCount(1, 'data.analise_credito.anexos.analise_financeira')
            ->assertJsonCount(1, 'data.analise_credito.anexos.parecer_juridico')
            ->assertJsonCount(1, 'data.analise_credito.anexos.analise_risco');

        $this->assertDatabaseHas('comercial.analise_credito', [
            'pipeline_uuid' => $pipelineUuid,
        ]);

        $this->assertDatabaseHas('comercial.transacoes_funil', [
            'pipeline_uuid' => $pipelineUuid,
            'funil' => 3,
        ]);
    }

    public function test_funil_4_only_advances_to_5_with_approved_parecer(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $this->actingAs($user, 'sanctum')->put("/api/comercial/pipelines/{$pipelineUuid}", [
            'parecer_alta_direcao' => json_encode([
                'parecer' => 'REPROVADO',
            ]),
        ])->assertOk();

        $blocked = $this->actingAs($user, 'sanctum')->patchJson("/api/comercial/pipelines/{$pipelineUuid}/funil", [
            'funil' => 5,
        ]);

        $blocked->assertStatus(422)
            ->assertJsonPath('message', 'A pipeline so pode avancar para contrato com parecer APROVADO.');

        $this->actingAs($user, 'sanctum')->put("/api/comercial/pipelines/{$pipelineUuid}", [
            'parecer_alta_direcao' => json_encode([
                'parecer' => 'APROVADO',
            ]),
        ])->assertOk();

        $approved = $this->actingAs($user, 'sanctum')->patchJson("/api/comercial/pipelines/{$pipelineUuid}/funil", [
            'funil' => 5,
        ]);

        $approved->assertOk()
            ->assertJsonPath('data.funil', 5);
    }

    public function test_anotacao_is_independent_but_linked_to_pipeline_and_allows_download(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);

        $storeResponse = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/anotacoes", [
            'nota' => 'Observacao geral do funil 3',
            'arquivos' => [
                UploadedFile::fake()->create('comprovante.pdf', 20, 'application/pdf'),
            ],
        ]);

        $storeResponse->assertCreated()
            ->assertJsonPath('data.pipeline_uuid', $pipelineUuid)
            ->assertJsonPath('data.funil', 3)
            ->assertJsonPath('data.usuario_uuid', $user->uuid)
            ->assertJsonCount(1, 'data.anexos');

        $anotacaoUuid = $storeResponse->json('data.uuid');
        $anexoUuid = $storeResponse->json('data.anexos.0.uuid');

        $this->getJson("/api/comercial/pipelines/{$pipelineUuid}/anotacoes")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/comercial/pipelines/{$pipelineUuid}/anotacoes/{$anotacaoUuid}")
            ->assertOk()
            ->assertJsonPath('data.uuid', $anotacaoUuid);

        $download = $this->get("/api/comercial/pipelines/{$pipelineUuid}/anotacoes/{$anotacaoUuid}/anexos/{$anexoUuid}/download");
        $download->assertOk();
    }

    private function advanceFunil(User $user, string $pipelineUuid, int $funil): void
    {
        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/comercial/pipelines/{$pipelineUuid}/funil", ['funil' => $funil])
            ->assertOk();
    }

    private function createPipeline(): string
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaElegivel();
        $canalUuid = $this->createCanalOrigem();
        $consultorUuid = $this->createConsultorVenda();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines', [
            'pessoa_uuid' => $pessoaUuid,
            'nome_contato' => 'CONTATO PADRAO',
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
        ]);

        $response->assertCreated();

        return $response->json('data.uuid');
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('pipeline.%d@example.com', self::$sequence),
            'nome' => 'USUARIO PIPELINE ' . self::$sequence,
            'cpf' => str_pad((string) (10000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }

    private function createPessoaElegivel(): string
    {
        return $this->createPessoaBase(true);
    }

    private function createPessoaNaoElegivel(): string
    {
        return $this->createPessoaBase(false);
    }

    private function createPessoaBase(bool $elegivel): string
    {
        self::$sequence++;

        $uuid = (string) Str::uuid();
        $documento = str_pad((string) (20000000000000 + self::$sequence), 14, '0', STR_PAD_LEFT);
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => $documento,
            'pf_pj' => 'PJ',
            'nome' => 'PESSOA PIPELINE ' . self::$sequence,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => !$elegivel ? false : true,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'grupo_empresarial_uuid' => null,
            'classificacao_uuid' => null,
            'regiao_uuid' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createEmpresa(): string
    {
        self::$sequence++;

        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $documento = str_pad((string) (30000000000000 + self::$sequence), 14, '0', STR_PAD_LEFT);
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => $documento,
            'pf_pj' => 'PJ',
            'nome' => 'EMPRESA PIPELINE ' . self::$sequence,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'grupo_empresarial_uuid' => null,
            'classificacao_uuid' => null,
            'regiao_uuid' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.empresa')->insert([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $pessoaUuid;
    }

    private function createCanalOrigem(): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.canal_origem')->insert([
            'uuid' => $uuid,
            'nome' => 'CANAL ' . Str::upper(Str::random(5)),
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createConsultorVenda(): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.consultor_venda')->insert([
            'uuid' => $uuid,
            'nome' => 'CONSULTOR ' . Str::upper(Str::random(5)),
            'ativo' => true,
            'telefone' => '65999990000',
            'email' => 'consultor.' . Str::lower(Str::random(5)) . '@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createProdutoServico(string $empresaUuid, string $nome): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'ativo' => true,
            'empresa_uuid' => $empresaUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createPlanoPagamento(): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.plano_pagamento')->insert([
            'uuid' => $uuid,
            'ativo' => true,
            'nome' => 'PLANO ' . Str::upper(Str::random(5)),
            'parcela_quantidade' => 3,
            'parcela_prazo' => 30,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createTipoFaturamento(): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.tipo_faturamento')->insert([
            'uuid' => $uuid,
            'ativo' => true,
            'nome' => 'TIPO ' . Str::upper(Str::random(5)),
            'origem' => 'EMISSAO',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }
}
