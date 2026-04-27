<?php

namespace Tests\Feature\Comercial;

use App\Enums\HistoricoTipo;
use App\Jobs\Email\SendEmailJob;
use App\Services\Docusign\DocusignService;
use App\Models\Crm\Cidade;
use App\Models\Crm\Estado;
use App\Models\Faturamento\ParametroFatura;
use App\Services\Reports\PdfGenerator;
use App\Services\Reports\PdfPageAppender;
use App\Models\User;
use App\Repositories\Faturamento\ParametroFaturaRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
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
            ->assertJsonPath('data.visualizada', false)
            ->assertJsonPath('data.total_produtos', 0);

        $pipelineUuid = $response->json('data.uuid');

        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'funil' => 1,
            'nome_contato' => 'JOAO COMERCIAL',
            'pessoa_uuid' => $pessoaUuid,
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
            'visualizada' => false,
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

    public function test_store_allows_creation_without_nome_contato(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaElegivel();
        $canalUuid = $this->createCanalOrigem();
        $consultorUuid = $this->createConsultorVenda();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines', [
            'pessoa_uuid' => $pessoaUuid,
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.funil', 1)
            ->assertJsonPath('data.nome_contato', '')
            ->assertJsonPath('data.visualizada', false);

        $pipelineUuid = $response->json('data.uuid');

        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'nome_contato' => '',
            'pessoa_uuid' => $pessoaUuid,
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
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

    public function test_store_returns_422_when_pessoa_has_active_pipeline_in_funil_1(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaElegivel();
        $canalUuid = $this->createCanalOrigem();
        $consultorUuid = $this->createConsultorVenda();

        $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 1,
            'ativo' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines', [
            'pessoa_uuid' => $pessoaUuid,
            'nome_contato' => 'Contato duplicado',
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'A pessoa informada ja possui pipeline ativa no funil 1 - Prospeccao.');
    }

    public function test_store_returns_422_when_pessoa_has_active_pipeline_in_funil_4(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaElegivel();
        $canalUuid = $this->createCanalOrigem();
        $consultorUuid = $this->createConsultorVenda();

        $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 4,
            'ativo' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines', [
            'pessoa_uuid' => $pessoaUuid,
            'nome_contato' => 'Contato bloqueado analise',
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'A pessoa informada ja possui pipeline ativa no funil 4 - Analise de Credito.');
    }

    public function test_store_allows_creation_when_existing_pipeline_is_in_funil_5(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaElegivel();
        $canalUuid = $this->createCanalOrigem();
        $consultorUuid = $this->createConsultorVenda();

        $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 5,
            'ativo' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines', [
            'pessoa_uuid' => $pessoaUuid,
            'nome_contato' => 'Novo contato contrato',
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.funil', 1)
            ->assertJsonPath('data.pessoa.uuid', $pessoaUuid);

        $this->assertSame(
            2,
            DB::table('comercial.pipeline')->where('pessoa_uuid', $pessoaUuid)->count()
        );
    }

    public function test_store_allows_creation_when_existing_pipeline_in_funis_1_to_4_is_inactive(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaElegivel();
        $canalUuid = $this->createCanalOrigem();
        $consultorUuid = $this->createConsultorVenda();

        $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 3,
            'ativo' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines', [
            'pessoa_uuid' => $pessoaUuid,
            'nome_contato' => 'Novo contato liberado',
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.funil', 1)
            ->assertJsonPath('data.pessoa.uuid', $pessoaUuid);

        $this->assertSame(
            2,
            DB::table('comercial.pipeline')->where('pessoa_uuid', $pessoaUuid)->count()
        );
    }

    public function test_store_emissao_direta_creates_pipeline_in_funil_6_with_propostas_and_parametros_fatura(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaElegivel([
            'nome' => 'TRANSPORTADORA DIRETA',
            'cpf_cnpj' => '35906079000163',
            'transportadora' => true,
            'posto' => false,
        ]);
        $canalUuid = $this->createCanalOrigem();
        $consultorUuid = $this->createConsultorVenda();
        $produtoUuid = $this->createProdutoServico($this->createEmpresa(), 'PRODUTO DIRETO');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoWithDias([1, 2]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines/emissao-direta', [
            'pessoa_uuid' => $pessoaUuid,
            'nome_contato' => ' Emissao Direta ',
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
            'propostas' => [
                [
                    'produto_servicos_uuid' => $produtoUuid,
                    'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
                    'taxa' => 2.5,
                    'taxa_pagamento_agencia' => 1.75,
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.funil', 6)
            ->assertJsonPath('data.nome_contato', 'EMISSAO DIRETA')
            ->assertJsonPath('data.visualizada', false)
            ->assertJsonPath('data.total_produtos', 1);

        $pipelineUuid = $response->json('data.uuid');

        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 6,
            'ativo' => true,
            'visualizada' => false,
        ]);

        $this->assertDatabaseHas('comercial.transacoes_funil', [
            'pipeline_uuid' => $pipelineUuid,
            'funil' => 6,
        ]);
        $this->assertDatabaseMissing('comercial.transacoes_funil', [
            'pipeline_uuid' => $pipelineUuid,
            'funil' => 1,
        ]);

        $this->assertDatabaseHas('comercial.anotacoes', [
            'pipeline_uuid' => $pipelineUuid,
            'nota' => 'Criado por emissao direta pulando o ciclo da pipeline.',
            'funil' => 6,
            'usuario_uuid' => $user->uuid,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_produto', [
            'pipeline_uuid' => $pipelineUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $produtoPipelineUuid = DB::table('comercial.pipeline_produto')
            ->where('pipeline_uuid', $pipelineUuid)
            ->where('produto_servicos_uuid', $produtoUuid)
            ->value('uuid');

        $this->assertDatabaseHas('comercial.pipeline_produto_detalhe', [
            'pipeline_produto_uuid' => $produtoPipelineUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => '2.50',
            'taxa_pagamento_agencia' => '1.75',
        ]);

        $this->assertDatabaseHas('faturamento.parametros_fatura', [
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => '2.50',
            'taxa_pagamento_agencia' => '1.75',
            'ativo' => true,
        ]);
    }

    public function test_store_emissao_direta_ignores_existing_active_pipeline_in_funis_1_to_4(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaElegivel();
        $canalUuid = $this->createCanalOrigem();
        $consultorUuid = $this->createConsultorVenda();
        $produtoUuid = $this->createProdutoServico($this->createEmpresa(), 'PRODUTO DIRETO DUPLO');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoWithDias([5]);

        $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 3,
            'ativo' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines/emissao-direta', [
            'pessoa_uuid' => $pessoaUuid,
            'consultor_venda_uuid' => $consultorUuid,
            'canal_origem_uuid' => $canalUuid,
            'propostas' => [
                [
                    'produto_servicos_uuid' => $produtoUuid,
                    'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
                    'taxa' => 3,
                    'taxa_pagamento_agencia' => 1.75,
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.funil', 6)
            ->assertJsonPath('data.pessoa.uuid', $pessoaUuid);

        $this->assertSame(
            2,
            DB::table('comercial.pipeline')->where('pessoa_uuid', $pessoaUuid)->count()
        );
    }

    public function test_store_emissao_direta_rejects_duplicate_produto_in_payload(): void
    {
        $user = $this->createAuthenticatedUser();
        $produtoUuid = $this->createProdutoServico($this->createEmpresa(), 'PRODUTO DUPLICADO');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoWithDias([3]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines/emissao-direta', [
            'pessoa_uuid' => $this->createPessoaElegivel(),
            'consultor_venda_uuid' => $this->createConsultorVenda(),
            'canal_origem_uuid' => $this->createCanalOrigem(),
            'propostas' => [
                [
                    'produto_servicos_uuid' => $produtoUuid,
                    'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
                    'taxa' => 3,
                    'taxa_pagamento_agencia' => 1.75,
                ],
                [
                    'produto_servicos_uuid' => $produtoUuid,
                    'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
                    'taxa' => 4,
                    'taxa_pagamento_agencia' => 1.75,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('propostas.1.produto_servicos_uuid');
    }

    public function test_store_emissao_direta_rejects_tipo_faturamento_without_plano_in_all_dias(): void
    {
        $user = $this->createAuthenticatedUser();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines/emissao-direta', [
            'pessoa_uuid' => $this->createPessoaElegivel(),
            'consultor_venda_uuid' => $this->createConsultorVenda(),
            'canal_origem_uuid' => $this->createCanalOrigem(),
            'propostas' => [
                [
                    'produto_servicos_uuid' => $this->createProdutoServico($this->createEmpresa(), 'PRODUTO SEM PLANO'),
                    'tipo_faturamento_uuid' => $this->createTipoFaturamento(),
                    'taxa' => 3,
                    'taxa_pagamento_agencia' => 1.75,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath(
                'message',
                'O tipo de faturamento informado nao possui plano de pagamento configurado em todos os dias.'
            );
    }

    public function test_store_emissao_direta_rejects_transportadora_without_taxa_pagamento_agencia(): void
    {
        $user = $this->createAuthenticatedUser();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/comercial/pipelines/emissao-direta', [
            'pessoa_uuid' => $this->createPessoaElegivel([
                'transportadora' => true,
                'posto' => false,
            ]),
            'consultor_venda_uuid' => $this->createConsultorVenda(),
            'canal_origem_uuid' => $this->createCanalOrigem(),
            'propostas' => [
                [
                    'produto_servicos_uuid' => $this->createProdutoServico($this->createEmpresa(), 'PRODUTO TAXA AGENCIA'),
                    'tipo_faturamento_uuid' => $this->createTipoFaturamentoWithDias([4]),
                    'taxa' => 3,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath(
                'message',
                'A taxa de pagamento da agencia e obrigatoria para pipelines de transportadora.'
            );
    }

    public function test_deactivate_route_sets_pipeline_as_inactive_without_changing_funil(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/comercial/pipelines/{$pipelineUuid}/inativar");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $pipelineUuid)
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.funil', 1)
            ->assertJsonPath('data.total_transacoes_funil', 1);

        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'ativo' => false,
            'funil' => 1,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_log', [
            'pipeline_uuid' => $pipelineUuid,
            'usuario_uuid' => $user->uuid,
            'acao' => 'update',
            'entidade' => 'pipeline',
        ]);
    }

    public function test_deactivate_route_is_idempotent_for_already_inactive_pipeline(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/comercial/pipelines/{$pipelineUuid}/inativar")
            ->assertOk();

        $logsAfterFirstCall = DB::table('comercial.pipeline_log')
            ->where('pipeline_uuid', $pipelineUuid)
            ->count();

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/comercial/pipelines/{$pipelineUuid}/inativar");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $pipelineUuid)
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.funil', 1);

        $this->assertSame(
            $logsAfterFirstCall,
            DB::table('comercial.pipeline_log')->where('pipeline_uuid', $pipelineUuid)->count()
        );
    }

    public function test_deactivate_route_does_not_create_new_transacao_funil(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $transacoesBefore = DB::table('comercial.transacoes_funil')
            ->where('pipeline_uuid', $pipelineUuid)
            ->count();

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/comercial/pipelines/{$pipelineUuid}/inativar");

        $response->assertOk()
            ->assertJsonPath('data.total_transacoes_funil', $transacoesBefore);

        $this->assertSame(
            $transacoesBefore,
            DB::table('comercial.transacoes_funil')->where('pipeline_uuid', $pipelineUuid)->count()
        );
    }

    public function test_deactivate_route_coexists_with_delete_soft_delete_contract(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/comercial/pipelines/{$pipelineUuid}/inativar")
            ->assertOk()
            ->assertJsonPath('data.ativo', false);

        $this->assertTrue(
            DB::table('comercial.pipeline')
                ->where('uuid', $pipelineUuid)
                ->whereNull('deleted_at')
                ->exists()
        );

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/pipelines/{$pipelineUuid}")
            ->assertNoContent();

        $this->assertSoftDeleted('comercial.pipeline', [
            'uuid' => $pipelineUuid,
        ]);
    }

    public function test_index_hides_inactive_pipeline_by_default_after_card_is_closed(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaAtivaUuid = $this->createPessoaCard([
            'nome' => 'PIPELINE ATIVA',
            'cpf_cnpj' => '51884644000105',
            'posto' => true,
        ]);
        $pessoaInativaUuid = $this->createPessoaCard([
            'nome' => 'PIPELINE ENCERRADA',
            'cpf_cnpj' => '29318225000160',
            'transportadora' => true,
        ]);

        $pipelineAtivaUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaAtivaUuid,
            'funil' => 1,
            'ativo' => true,
        ]);
        $pipelineInativaUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaInativaUuid,
            'funil' => 1,
            'ativo' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/comercial/pipelines?funil=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $pipelineAtivaUuid);

        $this->assertNotContains($pipelineInativaUuid, array_column($response->json('data'), 'uuid'));
    }

    public function test_index_allows_listing_inactive_pipeline_when_ativo_zero_is_informed(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaInativaUuid = $this->createPessoaCard([
            'nome' => 'PIPELINE ENCERRADA',
            'cpf_cnpj' => '15144527000116',
            'transportadora' => true,
        ]);
        $pipelineInativaUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaInativaUuid,
            'funil' => 1,
            'ativo' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/comercial/pipelines?funil=1&ativo=0');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $pipelineInativaUuid);
    }

    public function test_index_returns_kanban_card_shape_for_funil_1_with_canal_origem_and_masked_contact(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'TRANSPORTADORA ALFA',
            'cpf_cnpj' => '05037623000152',
            'transportadora' => true,
            'posto' => true,
        ]);
        $canalUuid = $this->createCanalOrigem('Site');

        $this->createPessoaTelefone($pessoaUuid, '67996756145', true);
        $this->createPessoaEmail($pessoaUuid, 'dev1@aproms.com.br', true);

        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'canal_origem_uuid' => $canalUuid,
            'funil' => 1,
            'nome_contato' => 'CONTATO ALFA',
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/comercial/pipelines?funil=1');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $pipelineUuid)
            ->assertJsonPath('data.0.nome', 'TRANSPORTADORA ALFA')
            ->assertJsonPath('data.0.cnpj', '05037623000152')
            ->assertJsonPath('data.0.tipo_empresa', 'T')
            ->assertJsonPath('data.0.visualizada', false)
            ->assertJsonPath('data.0.descricao', "Origem: Site\nContato: (67) 99675-6145\nE-mail: dev1@aproms.com.br")
            ->assertJsonPath('data.0.previsao_termino', null)
            ->assertJsonPath('data.0.funil', 1)
            ->assertJsonPath('data.0.pronto', false);
    }

    public function test_index_returns_funil_1_omitting_missing_lines_from_description(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'POSTO ORIGEM',
            'cpf_cnpj' => '69302448000150',
            'posto' => true,
        ]);
        $canalUuid = $this->createCanalOrigem('Indicacao');

        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'canal_origem_uuid' => $canalUuid,
            'funil' => 1,
            'nome_contato' => 'SEM CONTATO',
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/comercial/pipelines?funil=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $pipelineUuid)
            ->assertJsonPath('data.0.descricao', 'Origem: Indicacao');

        $this->assertStringNotContainsString('Contato:', $response->json('data.0.descricao'));
        $this->assertStringNotContainsString('E-mail:', $response->json('data.0.descricao'));
    }

    public function test_index_returns_funil_2_with_multiple_products_on_separate_lines(): void
    {
        $user = $this->createAuthenticatedUser();
        $empresaUuid = $this->createEmpresa();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'AUTO POSTO TIO SAM LTDA',
            'cpf_cnpj' => '16789263000161',
            'posto' => true,
        ]);

        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
            'nome_contato' => 'CONTATO PROPOSTA',
        ]);

        $planoA = $this->createPlanoPagamentoRow('TESTE', 2, 30);
        $planoB = $this->createPlanoPagamentoRow('PLANO B', 3, 30);
        $tipoA = $this->createTipoFaturamentoWithDias([2, 5]);
        $tipoB = $this->createTipoFaturamentoWithDias([3, 6]);
        $produtoA = $this->createProdutoServico($empresaUuid, 'CIOT');
        $produtoB = $this->createProdutoServico($empresaUuid, 'FRETE DIGITAL');

        $this->attachProdutoToPipeline($pipelineUuid, $produtoA, $planoA, $tipoA, '5.25');
        $this->attachProdutoToPipeline($pipelineUuid, $produtoB, $planoB, $tipoB, '7.50');

        $response = $this->actingAs($user, 'sanctum')->getJson("/api/comercial/pipelines?funil=2&pessoa_uuid={$pessoaUuid}");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath(
                'data.0.descricao',
                "CIOT | Taxa: 5.25% | Fat: 2 | Plan. Pag.: TESTE\nFRETE DIGITAL | Taxa: 7.5% | Fat: 2 | Plan. Pag.: PLANO B"
            )
            ->assertJsonPath('data.0.previsao_termino', null)
            ->assertJsonPath('data.0.pronto', false);
    }

    public function test_index_uses_funil_sla_to_calculate_previsao_termino_and_status(): void
    {
        Carbon::setTestNow('2026-04-15 10:00:00');

        try {
            $user = $this->createAuthenticatedUser();
            $pessoaUuid = $this->createPessoaCard([
                'nome' => 'PIPELINE COM SLA',
                'cpf_cnpj' => '60075509000188',
                'posto' => true,
            ]);

            $pipelineUuid = $this->createPipelineRow([
                'pessoa_uuid' => $pessoaUuid,
                'funil' => 2,
                'nome_contato' => 'SLA ATIVO',
                'created_at' => now()->subDays(6),
                'updated_at' => now()->subDays(3),
            ]);

            DB::table('comercial.pipeline_sla_funil')->insert([
                'uuid' => (string) Str::uuid(),
                'funil' => 2,
                'dias' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('comercial.transacoes_funil')->insert([
                'uuid' => (string) Str::uuid(),
                'pipeline_uuid' => $pipelineUuid,
                'funil' => 2,
                'data' => now()->subDays(3),
            ]);

            $response = $this->actingAs($user, 'sanctum')->getJson("/api/comercial/pipelines?funil=2&pessoa_uuid={$pessoaUuid}");

            $response->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.uuid', $pipelineUuid)
                ->assertJsonPath('data.0.sla_dias', 3)
                ->assertJsonPath('data.0.previsao_termino', '2026-04-15')
                ->assertJsonPath('data.0.status_sla', 'NO_PRAZO');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_index_returns_document_count_for_funil_3_and_keeps_current_texts_for_funis_6_7_8(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaBase = $this->createPessoaCard([
            'nome' => 'EMPRESA TEMPORARIA',
            'cpf_cnpj' => '46727404000182',
            'transportadora' => true,
        ]);

        $pipelineFunil3 = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaBase,
            'funil' => 3,
            'nome_contato' => 'DOCS',
        ]);
        $pipelineFunil6 = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaBase,
            'funil' => 6,
            'nome_contato' => 'ATIVACAO',
        ]);
        $pipelineFunil7 = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaBase,
            'funil' => 7,
            'nome_contato' => 'TREINAMENTO',
        ]);
        $pipelineFunil8 = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaBase,
            'funil' => 8,
            'nome_contato' => 'POS VENDA',
        ]);
        $tipoA = $this->createPipelineDocumentoTipoRow('DOC A', false, 1);
        $tipoB = $this->createPipelineDocumentoTipoRow('DOC B', false, 2);
        $tipoC = $this->createPipelineDocumentoTipoRow('DOC C', false, 3);

        $this->createPipelineDocumentoRow($pipelineFunil3, $tipoA, $user->uuid, 'doc-a.pdf');
        $this->createPipelineDocumentoRow($pipelineFunil3, $tipoB, $user->uuid, 'doc-b.pdf');
        $documentoExcluido = $this->createPipelineDocumentoRow($pipelineFunil3, $tipoC, $user->uuid, 'doc-c.pdf');

        DB::table('comercial.pipeline_documento')
            ->where('uuid', $documentoExcluido)
            ->update(['deleted_at' => now()]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/comercial/pipelines');

        $response->assertOk()
            ->assertJsonFragment([
                'uuid' => $pipelineFunil3,
                'descricao' => 'Documentos upados: 2',
                'funil' => 3,
            ])
            ->assertJsonFragment([
                'uuid' => $pipelineFunil6,
                'descricao' => 'Ativacao em andamento.',
                'funil' => 6,
            ])
            ->assertJsonFragment([
                'uuid' => $pipelineFunil7,
                'descricao' => 'Treinamento em andamento.',
                'funil' => 7,
            ])
            ->assertJsonFragment([
                'uuid' => $pipelineFunil8,
                'descricao' => 'Pos-venda em andamento.',
                'funil' => 8,
            ]);
    }

    public function test_index_returns_funil_4_descriptions_for_each_parecer_state(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'UNIAO DIESEL',
            'cpf_cnpj' => '04632549000150',
            'posto' => true,
        ]);

        $approved = $this->createPipelineRow(['pessoa_uuid' => $pessoaUuid, 'funil' => 4, 'nome_contato' => 'APROVADO']);
        $reproved = $this->createPipelineRow(['pessoa_uuid' => $pessoaUuid, 'funil' => 4, 'nome_contato' => 'REPROVADO']);
        $adjust = $this->createPipelineRow(['pessoa_uuid' => $pessoaUuid, 'funil' => 4, 'nome_contato' => 'ALTERAR']);
        $pending = $this->createPipelineRow(['pessoa_uuid' => $pessoaUuid, 'funil' => 4, 'nome_contato' => 'PENDENTE']);

        $this->createParecerForPipeline($approved, 'APROVADO');
        $this->createParecerForPipeline($reproved, 'REPROVADO');
        $this->createParecerForPipeline($adjust, 'ALTERAR');

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/comercial/pipelines?funil=4');

        $response->assertOk()
            ->assertJsonFragment(['uuid' => $approved, 'descricao' => 'Analise aprovada.'])
            ->assertJsonFragment(['uuid' => $reproved, 'descricao' => 'Analise reprovada.'])
            ->assertJsonFragment(['uuid' => $adjust, 'descricao' => 'Analise em andamento.'])
            ->assertJsonFragment(['uuid' => $pending, 'descricao' => 'Analise em andamento.']);
    }

    public function test_index_returns_funil_5_status_based_on_parecer_alta_direcao(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'AGRO BRASIL TRANSPORTES LTDA',
            'cpf_cnpj' => '53934996000179',
            'transportadora' => true,
        ]);

        $approvedPipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 5,
            'nome_contato' => 'CONTRATO APROVADO',
        ]);
        $pendingPipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 5,
            'nome_contato' => 'CONTRATO PENDENTE',
        ]);

        $this->createParecerForPipeline($approvedPipelineUuid, 'APROVADO');

        $response = $this->actingAs($user, 'sanctum')->getJson("/api/comercial/pipelines?funil=5&pessoa_uuid={$pessoaUuid}");

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'uuid' => $approvedPipelineUuid,
                'descricao' => 'Contrato aprovado.',
                'tipo_empresa' => 'T',
            ])
            ->assertJsonFragment([
                'uuid' => $pendingPipelineUuid,
                'descricao' => 'Contrato em andamento.',
                'tipo_empresa' => 'T',
            ]);
    }

    public function test_cadastradas_lists_all_pipelines_with_pessoa_data_and_null_motivo_when_not_reproved(): void
    {
        $user = $this->createAuthenticatedUser();
        $postoUuid = $this->createPessoaCard([
            'nome' => 'POSTO LISTADO',
            'cpf_cnpj' => '55503773000102',
            'posto' => true,
            'transportadora' => false,
        ]);
        $transportadoraUuid = $this->createPessoaCard([
            'nome' => 'TRANSPORTADORA LISTADA',
            'cpf_cnpj' => '35076418000120',
            'posto' => false,
            'transportadora' => true,
        ]);
        $pipelinePosto = $this->createPipelineRow([
            'pessoa_uuid' => $postoUuid,
            'ativo' => true,
        ]);
        $pipelineTransportadora = $this->createPipelineRow([
            'pessoa_uuid' => $transportadoraUuid,
            'ativo' => false,
            'funil' => 6,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/comercial/pipelines/cadastradas?per_page=10');

        $response->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment([
                'pipeline_uuid' => $pipelinePosto,
                'pessoa_uuid' => $postoUuid,
                'nome' => 'POSTO LISTADO',
                'cpf_cnpj' => '55503773000102',
                'tipo_empresa' => 'P',
                'motivo_fechamento' => null,
            ])
            ->assertJsonFragment([
                'pipeline_uuid' => $pipelineTransportadora,
                'pessoa_uuid' => $transportadoraUuid,
                'nome' => 'TRANSPORTADORA LISTADA',
                'cpf_cnpj' => '35076418000120',
                'tipo_empresa' => 'T',
                'motivo_fechamento' => null,
            ]);
    }

    public function test_cadastradas_returns_motivo_fechamento_for_reproved_pipeline(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'CLIENTE REPROVADO',
            'cpf_cnpj' => '87554025000101',
            'posto' => true,
        ]);
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 4,
            'ativo' => false,
        ]);
        $motivoUuid = $this->createMotivoReprovacaoRow('SEM LIMITE DE CREDITO');
        $this->createParecerForPipeline($pipelineUuid, 'REPROVADO', null, $motivoUuid);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/comercial/pipelines/cadastradas?per_page=10');

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment([
                'pipeline_uuid' => $pipelineUuid,
                'pessoa_uuid' => $pessoaUuid,
                'nome' => 'CLIENTE REPROVADO',
                'cpf_cnpj' => '87554025000101',
                'tipo_empresa' => 'P',
                'motivo_fechamento' => 'SEM LIMITE DE CREDITO',
            ]);
    }

    public function test_show_returns_historico_with_annotations_from_all_funis(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $funil1 = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/anotacoes", [
            'nota' => 'Anotacao do funil 1',
            'arquivos' => [
                UploadedFile::fake()->create('funil-1.pdf', 10, 'application/pdf'),
            ],
        ]);
        $funil1->assertCreated();

        $anotacaoFunil1Uuid = $funil1->json('data.uuid');
        $anexoFunil1Uuid = $funil1->json('data.anexos.0.uuid');

        DB::table('comercial.anotacoes')
            ->where('uuid', $anotacaoFunil1Uuid)
            ->update([
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ]);

        $this->advanceFunil($user, $pipelineUuid, 2);

        $funil2 = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/anotacoes", [
            'nota' => 'Anotacao do funil 2',
        ]);
        $funil2->assertCreated();

        $anotacaoFunil2Uuid = $funil2->json('data.uuid');

        DB::table('comercial.anotacoes')
            ->where('uuid', $anotacaoFunil2Uuid)
            ->update([
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ]);

        $this->advanceFunil($user, $pipelineUuid, 3);

        $funil3 = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/anotacoes", [
            'nota' => 'Anotacao do funil 3',
        ]);
        $funil3->assertCreated();

        $response = $this->actingAs($user, 'sanctum')->getJson("/api/comercial/pipelines/{$pipelineUuid}");

        $response->assertOk()
            ->assertJsonCount(3, 'data.historico');

        $historico = $response->json('data.historico');

        $this->assertSame('Anotacao do funil 3', $historico[0]['conteudo']);
        $this->assertSame($user->nome, $historico[0]['autor']);
        $this->assertSame(now()->format('d-m-Y'), $historico[0]['data']);
        $this->assertTrue($historico[0]['destacado']);
        $this->assertArrayNotHasKey('inline', $historico[0]);
        $this->assertArrayNotHasKey('anexo', $historico[0]);

        $this->assertSame('Anotacao do funil 2', $historico[1]['conteudo']);
        $this->assertFalse($historico[1]['destacado']);
        $this->assertArrayNotHasKey('inline', $historico[1]);
        $this->assertArrayNotHasKey('anexo', $historico[1]);

        $this->assertSame($anotacaoFunil1Uuid, $historico[2]['id']);
        $this->assertSame('Anotacao do funil 1', $historico[2]['conteudo']);
        $this->assertFalse($historico[2]['destacado']);
        $this->assertArrayNotHasKey('inline', $historico[2]);
        $this->assertSame([$anexoFunil1Uuid], $historico[2]['anexo']);
    }

    public function test_show_returns_documentos_only_for_common_types_when_pipeline_is_posto(): void
    {
        $user = $this->createAuthenticatedUser();
        $postoUuid = $this->createPessoaCard([
            'nome' => 'POSTO TESTE',
            'cpf_cnpj' => '16789263000161',
            'posto' => true,
        ]);
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $postoUuid,
            'funil' => 3,
            'nome_contato' => 'DOCS POSTO',
        ]);
        $tipoComumUuid = $this->createPipelineDocumentoTipoRow('CONTRATO SOCIAL / ALTERAÇÃO', false, 1);
        $this->createPipelineDocumentoTipoRow('DRE', true, 2);
        $this->createPipelineDocumentoRow($pipelineUuid, $tipoComumUuid, $user->uuid, 'contrato.pdf');

        $response = $this->actingAs($user, 'sanctum')->getJson("/api/comercial/pipelines/{$pipelineUuid}");

        $response->assertOk()
            ->assertJsonPath('data.visualizada', true)
            ->assertJsonCount(1, 'data.documentos')
            ->assertJsonPath('data.documentos.0.tipo_uuid', $tipoComumUuid)
            ->assertJsonPath('data.documentos.0.nome', 'CONTRATO SOCIAL / ALTERAÇÃO')
            ->assertJsonPath('data.documentos.0.somente_transportadora', false)
            ->assertJsonPath('data.documentos.0.arquivos.0.nome_original', 'contrato.pdf')
            ->assertJsonPath('data.documentos.0.arquivos.0.autor', $user->nome);

        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'visualizada' => true,
        ]);
    }

    public function test_show_returns_documentos_upados_summary_for_each_socio_in_funil_3(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'TRANSPORTADORA COM SOCIOS',
            'cpf_cnpj' => '16789263000161',
            'transportadora' => true,
        ]);
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 3,
            'nome_contato' => 'DOCS SOCIOS',
        ]);
        $qualificacaoUuid = $this->createQualificacaoSocio('SOCIO ADMINISTRADOR');
        $qualificacaoCodigo = DB::table('crm.qualificacao_socio')
            ->where('uuid', $qualificacaoUuid)
            ->value('codigo');
        $socioComDocumentosUuid = $this->createSocioPessoa('SOCIO COM DOCUMENTOS');
        $socioSemDocumentosUuid = $this->createSocioPessoa('SOCIO SEM DOCUMENTOS');

        $this->createSocioVinculo($pessoaUuid, $socioComDocumentosUuid, 60, $qualificacaoUuid);
        $this->createSocioVinculo($pessoaUuid, $socioSemDocumentosUuid, 40);

        foreach (['documento_identificacao', 'certidao_casamento', 'comprovante_residencia', 'declaracao'] as $tipo) {
            $this->createSocioDocumento($socioComDocumentosUuid, $tipo, $user->uuid);
        }

        $response = $this->actingAs($user, 'sanctum')->getJson("/api/comercial/pipelines/{$pipelineUuid}");

        $response->assertOk()
            ->assertJsonCount(2, 'data.socios')
            ->assertJsonPath('data.socios.0.pessoa.nome', 'SOCIO COM DOCUMENTOS')
            ->assertJsonPath('data.socios.0.documentos_upados', '4/6')
            ->assertJsonPath('data.socios.0.qualificacao.uuid', $qualificacaoUuid)
            ->assertJsonPath('data.socios.0.qualificacao.codigo', $qualificacaoCodigo)
            ->assertJsonPath('data.socios.0.qualificacao.nome', 'SOCIO ADMINISTRADOR')
            ->assertJsonPath('data.socios.1.pessoa.nome', 'SOCIO SEM DOCUMENTOS')
            ->assertJsonPath('data.socios.1.documentos_upados', '0/6')
            ->assertJsonPath('data.socios.1.qualificacao.uuid', null)
            ->assertJsonPath('data.socios.1.qualificacao.codigo', null)
            ->assertJsonPath('data.socios.1.qualificacao.nome', null);
    }

    public function test_show_returns_sla_history_for_each_funil_passed_by_pipeline(): void
    {
        Carbon::setTestNow('2026-04-16 10:00:00');

        try {
            $user = $this->createAuthenticatedUser();
            $pipelineUuid = $this->createPipelineRow([
                'funil' => 3,
                'created_at' => '2026-04-10 08:00:00',
                'updated_at' => '2026-04-15 14:00:00',
            ]);

            DB::table('comercial.pipeline_sla_funil')->insert([
                [
                    'uuid' => (string) Str::uuid(),
                    'funil' => 1,
                    'dias' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'funil' => 2,
                    'dias' => 3,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'funil' => 3,
                    'dias' => 4,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            DB::table('comercial.transacoes_funil')->insert([
                [
                    'uuid' => (string) Str::uuid(),
                    'pipeline_uuid' => $pipelineUuid,
                    'funil' => 1,
                    'data' => '2026-04-10 08:00:00',
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'pipeline_uuid' => $pipelineUuid,
                    'funil' => 2,
                    'data' => '2026-04-12 09:00:00',
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'pipeline_uuid' => $pipelineUuid,
                    'funil' => 3,
                    'data' => '2026-04-15 14:00:00',
                ],
            ]);

            $response = $this->actingAs($user, 'sanctum')->getJson("/api/comercial/pipelines/{$pipelineUuid}");

            $response->assertOk()
                ->assertJsonPath('data.sla.funil', 3)
                ->assertJsonPath('data.sla.funil_titulo', 'Documentacao')
                ->assertJsonPath('data.sla.dias', 4)
                ->assertJsonPath('data.sla.data_inicio', '2026-04-15')
                ->assertJsonPath('data.sla.previsao_termino', '2026-04-19')
                ->assertJsonPath('data.sla.status', 'NO_PRAZO')
                ->assertJsonCount(3, 'data.sla.historico_funis')
                ->assertJsonPath('data.sla.historico_funis.0.funil', 1)
                ->assertJsonPath('data.sla.historico_funis.0.funil_titulo', 'Prospeccao')
                ->assertJsonPath('data.sla.historico_funis.0.dias', 2)
                ->assertJsonPath('data.sla.historico_funis.0.data_inicio', '2026-04-10')
                ->assertJsonPath('data.sla.historico_funis.0.data_fim', '2026-04-12')
                ->assertJsonPath('data.sla.historico_funis.0.previsao_termino', '2026-04-12')
                ->assertJsonPath('data.sla.historico_funis.0.status', 'CONCLUIDO_NO_PRAZO')
                ->assertJsonPath('data.sla.historico_funis.1.funil', 2)
                ->assertJsonPath('data.sla.historico_funis.1.funil_titulo', 'Proposta')
                ->assertJsonPath('data.sla.historico_funis.1.dias', 3)
                ->assertJsonPath('data.sla.historico_funis.1.data_inicio', '2026-04-12')
                ->assertJsonPath('data.sla.historico_funis.1.data_fim', '2026-04-15')
                ->assertJsonPath('data.sla.historico_funis.1.previsao_termino', '2026-04-15')
                ->assertJsonPath('data.sla.historico_funis.1.status', 'CONCLUIDO_NO_PRAZO')
                ->assertJsonPath('data.sla.historico_funis.2.funil', 3)
                ->assertJsonPath('data.sla.historico_funis.2.funil_titulo', 'Documentacao')
                ->assertJsonPath('data.sla.historico_funis.2.dias', 4)
                ->assertJsonPath('data.sla.historico_funis.2.data_inicio', '2026-04-15')
                ->assertJsonPath('data.sla.historico_funis.2.data_fim', null)
                ->assertJsonPath('data.sla.historico_funis.2.previsao_termino', '2026-04-19')
                ->assertJsonPath('data.sla.historico_funis.2.status', 'NO_PRAZO');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_show_returns_unique_sla_history_per_funil_when_pipeline_returns_to_previous_funil(): void
    {
        Carbon::setTestNow('2026-04-16 10:00:00');

        try {
            $user = $this->createAuthenticatedUser();
            $pipelineUuid = $this->createPipelineRow([
                'funil' => 2,
                'created_at' => '2026-04-10 08:00:00',
                'updated_at' => '2026-04-15 14:00:00',
            ]);

            DB::table('comercial.pipeline_sla_funil')->insert([
                [
                    'uuid' => (string) Str::uuid(),
                    'funil' => 1,
                    'dias' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'funil' => 2,
                    'dias' => 3,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'funil' => 3,
                    'dias' => 4,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            DB::table('comercial.transacoes_funil')->insert([
                [
                    'uuid' => (string) Str::uuid(),
                    'pipeline_uuid' => $pipelineUuid,
                    'funil' => 1,
                    'data' => '2026-04-10 08:00:00',
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'pipeline_uuid' => $pipelineUuid,
                    'funil' => 2,
                    'data' => '2026-04-12 09:00:00',
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'pipeline_uuid' => $pipelineUuid,
                    'funil' => 3,
                    'data' => '2026-04-14 11:00:00',
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'pipeline_uuid' => $pipelineUuid,
                    'funil' => 2,
                    'data' => '2026-04-15 14:00:00',
                ],
            ]);

            $response = $this->actingAs($user, 'sanctum')->getJson("/api/comercial/pipelines/{$pipelineUuid}");

            $response->assertOk()
                ->assertJsonCount(3, 'data.sla.historico_funis')
                ->assertJsonPath('data.sla.historico_funis.0.funil', 1)
                ->assertJsonPath('data.sla.historico_funis.1.funil', 2)
                ->assertJsonPath('data.sla.historico_funis.2.funil', 3)
                ->assertJsonPath('data.sla.historico_funis.1.data_inicio', '2026-04-15')
                ->assertJsonPath('data.sla.historico_funis.1.data_fim', null)
                ->assertJsonPath('data.sla.historico_funis.1.previsao_termino', '2026-04-18')
                ->assertJsonPath('data.sla.historico_funis.1.status', 'NO_PRAZO');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_show_returns_produtos_in_flat_shape_using_latest_log_metadata(): void
    {
        $oldAuthor = $this->createAuthenticatedUser();
        $newAuthor = $this->createAuthenticatedUser();
        $latestLogAt = now()->subDay();
        $pipelineUuid = $this->createPipelineRow([
            'funil' => 2,
            'nome_contato' => 'PROPOSTA DETALHE',
        ]);
        $empresaUuid = $this->createEmpresa();
        $planoUuid = $this->createPlanoPagamentoRow('TESTE TESTE', 2, 30);
        $tipoUuid = $this->createTipoFaturamentoRow('SEMANAL', [2, 5]);
        $produtoServicoUuid = $this->createProdutoServico($empresaUuid, 'FRETE DIGITAL');
        $financialConfig = $this->defaultFinancialConfig();
        $produtoUuid = $this->attachProdutoToPipeline(
            $pipelineUuid,
            $produtoServicoUuid,
            $planoUuid,
            $tipoUuid,
            '0.50',
            $financialConfig
        );
        $detalheUuid = DB::table('comercial.pipeline_produto_detalhe')
            ->where('pipeline_produto_uuid', $produtoUuid)
            ->value('uuid');

        $this->createPipelineLog($pipelineUuid, $oldAuthor->uuid, 'pipeline_produto', $produtoUuid, now()->subDays(2));
        $this->createPipelineLog($pipelineUuid, $newAuthor->uuid, 'pipeline_produto_detalhe', $detalheUuid, $latestLogAt);

        $response = $this->actingAs($newAuthor, 'sanctum')->getJson("/api/comercial/pipelines/{$pipelineUuid}");

        $response->assertOk()
            ->assertJsonPath('data.produtos.0.uuid', $produtoUuid)
            ->assertJsonPath('data.produtos.0.nome', 'FRETE DIGITAL')
            ->assertJsonPath('data.produtos.0.taxa', 0.5)
            ->assertJsonPath('data.produtos.0.taxa_pagamento_agencia', (float) $this->defaultTaxaPagamentoAgencia())
            ->assertJsonPath('data.produtos.0.tipo_faturamento', 'SEMANAL')
            ->assertJsonPath('data.produtos.0.autor', $newAuthor->nome)
            ->assertJsonPath('data.produtos.0.data', $latestLogAt->toISOString());

        $this->assertSame(
            ['uuid', 'nome', 'taxa', 'taxa_pagamento_agencia', 'tipo_faturamento', 'autor', 'data'],
            array_keys($response->json('data.produtos.0'))
        );
    }

    public function test_show_returns_produtos_with_created_at_fallback_when_item_has_no_log(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipelineRow([
            'funil' => 2,
            'nome_contato' => 'SEM LOG',
        ]);
        $empresaUuid = $this->createEmpresa();
        $planoUuid = $this->createPlanoPagamentoRow('PLANO BASE', 2, 30);
        $tipoUuid = $this->createTipoFaturamentoRow('MENSAL', [1, 4]);
        $produtoServicoUuid = $this->createProdutoServico($empresaUuid, 'CARTA FRETE');
        $financialConfig = $this->defaultFinancialConfig();
        $produtoUuid = $this->attachProdutoToPipeline(
            $pipelineUuid,
            $produtoServicoUuid,
            $planoUuid,
            $tipoUuid,
            '1.50',
            $financialConfig
        );
        $fallbackDate = '2026-02-24 10:30:00';

        DB::table('comercial.pipeline_produto')
            ->where('uuid', $produtoUuid)
            ->update([
                'created_at' => $fallbackDate,
                'updated_at' => $fallbackDate,
            ]);

        $response = $this->actingAs($user, 'sanctum')->getJson("/api/comercial/pipelines/{$pipelineUuid}");

        $response->assertOk()
            ->assertJsonPath('data.produtos.0.uuid', $produtoUuid)
            ->assertJsonPath('data.produtos.0.nome', 'CARTA FRETE')
            ->assertJsonPath('data.produtos.0.taxa', 1.5)
            ->assertJsonPath('data.produtos.0.taxa_pagamento_agencia', (float) $this->defaultTaxaPagamentoAgencia())
            ->assertJsonPath('data.produtos.0.tipo_faturamento', 'MENSAL')
            ->assertJsonPath('data.produtos.0.autor', null)
            ->assertJsonPath('data.produtos.0.data', \Illuminate\Support\Carbon::parse($fallbackDate)->toISOString());
    }

    public function test_funil_3_store_documento_uploads_single_file_and_returns_full_payload(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $tipoUuid = $this->createPipelineDocumentoTipoRow('FICHA CADASTRAL', false, 1);

        $response = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/documentos", [
            'documentos' => [
                $tipoUuid => UploadedFile::fake()->create('ficha-1.pdf', 20, 'application/pdf'),
            ],
        ]);

        $response->assertCreated()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.tipo_uuid', $tipoUuid)
            ->assertJsonPath('data.0.nome', 'FICHA CADASTRAL')
            ->assertJsonPath('data.0.somente_transportadora', false)
            ->assertJsonCount(1, 'data.0.arquivos')
            ->assertJsonPath('data.0.arquivos.0.nome_original', 'ficha-1.pdf')
            ->assertJsonPath('data.0.arquivos.0.autor', $user->nome);

        $this->assertDatabaseCount('comercial.pipeline_documento', 1);
        $this->assertDatabaseHas('comercial.pipeline_log', [
            'pipeline_uuid' => $pipelineUuid,
            'entidade' => 'pipeline_documento',
            'acao' => 'create',
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}/documentos")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.tipo_uuid', $tipoUuid)
            ->assertJsonCount(1, 'data.0.arquivos');
    }

    public function test_funil_3_store_documento_uploads_multiple_types_and_returns_full_payload(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $tipoCadastroUuid = $this->createPipelineDocumentoTipoRow('FICHA CADASTRAL', false, 1);
        $tipoContratoUuid = $this->createPipelineDocumentoTipoRow('CONTRATO SOCIAL', false, 2);

        $response = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/documentos", [
            'documentos' => [
                $tipoCadastroUuid => UploadedFile::fake()->create('ficha-cadastral.pdf', 20, 'application/pdf'),
                $tipoContratoUuid => UploadedFile::fake()->create('contrato-social.pdf', 20, 'application/pdf'),
            ],
        ]);

        $response->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.tipo_uuid', $tipoCadastroUuid)
            ->assertJsonPath('data.0.arquivos.0.nome_original', 'ficha-cadastral.pdf')
            ->assertJsonPath('data.1.tipo_uuid', $tipoContratoUuid)
            ->assertJsonPath('data.1.arquivos.0.nome_original', 'contrato-social.pdf');

        $this->assertDatabaseCount('comercial.pipeline_documento', 2);
        $this->assertSame(
            2,
            DB::table('comercial.pipeline_log')
                ->where('pipeline_uuid', $pipelineUuid)
                ->where('entidade', 'pipeline_documento')
                ->where('acao', 'create')
                ->count()
        );
    }

    public function test_funil_3_store_documento_replaces_active_document_of_same_type_and_keeps_new_batch(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $tipoInscricaoUuid = $this->createPipelineDocumentoTipoRow('INSCRIÇÃO ESTADUAL', false, 1);
        $tipoContratoUuid = $this->createPipelineDocumentoTipoRow('CONTRATO SOCIAL', false, 2);

        $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/documentos", [
            'documentos' => [
                $tipoInscricaoUuid => UploadedFile::fake()->create('inscricao.pdf', 20, 'application/pdf'),
            ],
        ])->assertCreated();

        $documentoAnterior = DB::table('comercial.pipeline_documento')
            ->where('pipeline_uuid', $pipelineUuid)
            ->where('pipeline_documento_tipo_uuid', $tipoInscricaoUuid)
            ->whereNull('deleted_at')
            ->first();

        $this->assertNotNull($documentoAnterior);

        $response = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/documentos", [
            'documentos' => [
                $tipoInscricaoUuid => UploadedFile::fake()->create('inscricao-nova.pdf', 20, 'application/pdf'),
                $tipoContratoUuid => UploadedFile::fake()->create('contrato-social.pdf', 20, 'application/pdf'),
            ],
        ]);

        $response->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.tipo_uuid', $tipoInscricaoUuid)
            ->assertJsonPath('data.0.arquivos.0.nome_original', 'inscricao-nova.pdf')
            ->assertJsonPath('data.1.tipo_uuid', $tipoContratoUuid)
            ->assertJsonPath('data.1.arquivos.0.nome_original', 'contrato-social.pdf');

        $this->assertSoftDeleted('comercial.pipeline_documento', [
            'uuid' => $documentoAnterior->uuid,
        ]);

        Storage::disk((string) config('filesystems.default'))->assertMissing((string) $documentoAnterior->pasta);

        $this->assertSame(
            2,
            DB::table('comercial.pipeline_documento')
                ->where('pipeline_uuid', $pipelineUuid)
                ->whereNull('deleted_at')
                ->count()
        );

        $this->assertSame(
            3,
            DB::table('comercial.pipeline_log')
                ->where('pipeline_uuid', $pipelineUuid)
                ->where('entidade', 'pipeline_documento')
                ->count()
        );
    }

    public function test_funil_3_store_documento_returns_422_outside_documentacao(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $tipoCartaoUuid = $this->createPipelineDocumentoTipoRow('CARTÃO CNPJ', false, 1);
        $tipoContratoUuid = $this->createPipelineDocumentoTipoRow('CONTRATO SOCIAL', false, 2);

        $response = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/documentos", [
            'documentos' => [
                $tipoCartaoUuid => UploadedFile::fake()->create('cnpj.pdf', 20, 'application/pdf'),
                $tipoContratoUuid => UploadedFile::fake()->create('contrato-social.pdf', 20, 'application/pdf'),
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Os documentos do funil 3 so podem ser gerenciados quando a pipeline estiver em Documentacao.'
            );

        $this->assertDatabaseCount('comercial.pipeline_documento', 0);
    }

    public function test_funil_3_store_documento_returns_422_when_documentos_key_is_not_uuid(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);

        $response = $this->withHeaders(['Accept' => 'application/json'])
            ->actingAs($user, 'sanctum')
            ->post("/api/comercial/pipelines/{$pipelineUuid}/documentos", [
                'documentos' => [
                    'tipo-invalido' => UploadedFile::fake()->create('ficha-1.pdf', 20, 'application/pdf'),
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('documentos.tipo-invalido');

        $this->assertDatabaseCount('comercial.pipeline_documento', 0);
    }

    public function test_funil_3_store_documento_returns_422_when_batch_contains_inactive_type(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $tipoFichaUuid = $this->createPipelineDocumentoTipoRow('FICHA CADASTRAL', false, 1);
        $tipoContratoUuid = $this->createPipelineDocumentoTipoRow('CONTRATO SOCIAL', false, 2, false);

        $response = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/documentos", [
            'documentos' => [
                $tipoFichaUuid => UploadedFile::fake()->create('ficha.pdf', 20, 'application/pdf'),
                $tipoContratoUuid => UploadedFile::fake()->create('contrato.pdf', 20, 'application/pdf'),
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'O tipo de documento informado nao foi encontrado ou esta inativo.');

        $this->assertDatabaseCount('comercial.pipeline_documento', 0);
    }

    public function test_funil_3_store_documento_returns_422_for_transportadora_only_type_on_posto_pipeline(): void
    {
        $user = $this->createAuthenticatedUser();
        $postoUuid = $this->createPessoaCard([
            'nome' => 'POSTO SEM DRE',
            'cpf_cnpj' => '46727404000182',
            'posto' => true,
        ]);
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $postoUuid,
            'funil' => 3,
            'nome_contato' => 'FUNIL 3 POSTO',
        ]);
        $tipoFichaUuid = $this->createPipelineDocumentoTipoRow('FICHA CADASTRAL', false, 1);
        $tipoDreUuid = $this->createPipelineDocumentoTipoRow('DRE', true, 2);

        $response = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/documentos", [
            'documentos' => [
                $tipoFichaUuid => UploadedFile::fake()->create('ficha.pdf', 20, 'application/pdf'),
                $tipoDreUuid => UploadedFile::fake()->create('dre.pdf', 20, 'application/pdf'),
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Este tipo de documento e exclusivo para pipelines de transportadora.');

        $this->assertDatabaseCount('comercial.pipeline_documento', 0);
    }

    public function test_funil_3_downloads_documento_and_delete_soft_deletes_it_with_log(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $tipoUuid = $this->createPipelineDocumentoTipoRow('COMPROVANTE DE ENDEREÇO', false, 1);

        $storeResponse = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/documentos", [
            'documentos' => [
                $tipoUuid => UploadedFile::fake()->create('endereco.pdf', 20, 'application/pdf'),
            ],
        ]);

        $documentoUuid = $storeResponse->json('data.0.arquivos.0.uuid');
        $path = DB::table('comercial.pipeline_documento')
            ->where('uuid', $documentoUuid)
            ->value('pasta');

        Storage::disk((string) config('filesystems.default'))->assertExists($path);

        $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/pipelines/{$pipelineUuid}/documentos/{$documentoUuid}/download")
            ->assertOk();

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/pipelines/{$pipelineUuid}/documentos/{$documentoUuid}")
            ->assertNoContent();

        $this->assertSoftDeleted('comercial.pipeline_documento', [
            'uuid' => $documentoUuid,
            'pipeline_uuid' => $pipelineUuid,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_log', [
            'pipeline_uuid' => $pipelineUuid,
            'entidade' => 'pipeline_documento',
            'entidade_uuid' => $documentoUuid,
            'acao' => 'delete',
        ]);
    }

    public function test_funil_3_can_advance_to_4_without_documents(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);

        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/comercial/pipelines/{$pipelineUuid}/funil", [
            'funil' => 4,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.funil', 4);
    }

    public function test_funil_2_enviar_email_defaults_to_both_pdfs_and_uses_principal_email(): void
    {
        Queue::fake();

        $fakePdfGenerator = $this->fakePdfGenerator();
        $fakePdfPageAppender = $this->fakePdfPageAppender();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);
        $this->app->instance(PdfPageAppender::class, $fakePdfPageAppender);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'POSTO DESTINATARIO',
            'posto' => true,
            'transportadora' => false,
        ]);
        $consultorUuid = $this->createConsultorVenda([
            'nome' => 'CONSULTOR ASSINATURA',
            'email' => 'consultor.assinatura@example.com',
            'telefone' => '65988887777',
        ]);
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'consultor_venda_uuid' => $consultorUuid,
            'funil' => 2,
        ]);

        $this->createPessoaEmail($pessoaUuid, 'secundario@example.com', false);
        $this->createPessoaEmail($pessoaUuid, 'principal@example.com', true);
        $this->createPessoaEndereco($pessoaUuid, 'Cuiaba', 'MT');

        $postoAtivoUuid = $this->createPessoaCard([
            'nome' => 'POSTO ATIVO LISTA',
            'posto' => true,
            'transportadora' => false,
            'ativo' => true,
        ]);
        $this->createPessoaEndereco($postoAtivoUuid, 'Campo Grande', 'MS');

        $this->createPessoaCard([
            'nome' => 'POSTO INATIVO LISTA',
            'posto' => true,
            'transportadora' => false,
            'ativo' => false,
        ]);

        $transportadoraAtivaUuid = $this->createPessoaCard([
            'nome' => 'TRANSPORTADORA ATIVA LISTA',
            'posto' => false,
            'transportadora' => true,
            'ativo' => true,
        ]);
        $this->createPessoaEndereco($transportadoraAtivaUuid, 'Rondonopolis', 'MT');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/enviar-email", []);

        $response->assertOk()
            ->assertJsonPath('data.destinatarios.0.email', 'principal@example.com')
            ->assertJsonPath('data.anexos.enviar_relacao_clientes_pdf', true)
            ->assertJsonPath('data.anexos.enviar_apresentacao_comercial_pdf', true)
            ->assertJsonCount(2, 'data.anexos.arquivos');

        Queue::assertPushed(SendEmailJob::class, function (SendEmailJob $job): bool {
            $attachments = $job->payload['attachments'] ?? [];

            $this->assertCount(2, $attachments);
            $this->assertSame('principal@example.com', $job->payload['recipient']['email']);

            $relacaoContent = base64_decode($attachments[0]['content_base64'], true);
            $apresentacaoContent = base64_decode($attachments[1]['content_base64'], true);

            $this->assertIsString($relacaoContent);
            $this->assertIsString($apresentacaoContent);
            $this->assertStringContainsString('POSTO ATIVO LISTA', $relacaoContent);
            $this->assertStringContainsString('TRANSPORTADORA ATIVA LISTA', $relacaoContent);
            $this->assertStringNotContainsString('POSTO INATIVO LISTA', $relacaoContent);
            $this->assertStringContainsString('Apresentação Aproms Posto.pdf', $apresentacaoContent);
            $this->assertStringContainsString('POSTO DESTINATARIO', $apresentacaoContent);
            $this->assertStringContainsString('Resumo da Proposta Comercial', $apresentacaoContent);
            $this->assertStringNotContainsString('CONSULTOR ASSINATURA', $apresentacaoContent);

            $html = (string) ($job->payload['content']['html'] ?? '');
            $text = (string) ($job->payload['content']['text'] ?? '');

            $this->assertStringContainsString('Assinado por:', $html);
            $this->assertStringContainsString('CONSULTOR ASSINATURA', $html);
            $this->assertStringContainsString('consultor.assinatura@example.com', $html);
            $this->assertStringContainsString('65988887777', $html);
            $this->assertStringContainsString('Assinado por:', $text);
            $this->assertStringContainsString('CONSULTOR ASSINATURA', $text);
            $this->assertStringContainsString('consultor.assinatura@example.com', $text);
            $this->assertStringContainsString('65988887777', $text);

            return true;
        });
    }

    public function test_funil_2_preview_email_pdf_returns_relacao_clientes_pdf_inline(): void
    {
        $fakePdfGenerator = $this->fakePdfGenerator();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);

        $postoAtivoUuid = $this->createPessoaCard([
            'nome' => 'POSTO PREVIEW',
            'posto' => true,
            'transportadora' => false,
            'ativo' => true,
        ]);
        $this->createPessoaEndereco($postoAtivoUuid, 'Cuiaba', 'MT');

        $response = $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/pipelines/{$pipelineUuid}/enviar-email/preview/relacao-clientes");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'inline; filename=\"relacao-clientes-ativos.pdf\"');
        $this->assertStringContainsString('POSTO PREVIEW', (string) $response->getContent());
    }

    public function test_funil_2_preview_email_pdf_filters_relacao_clientes_by_tipo_flags(): void
    {
        $fakePdfGenerator = $this->fakePdfGenerator();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);

        $postoAtivoUuid = $this->createPessoaCard([
            'nome' => 'POSTO FLAG PREVIEW',
            'posto' => true,
            'transportadora' => false,
            'ativo' => true,
        ]);
        $this->createPessoaEndereco($postoAtivoUuid, 'Cuiaba', 'MT');

        $transportadoraAtivaUuid = $this->createPessoaCard([
            'nome' => 'TRANSPORTADORA FLAG PREVIEW',
            'posto' => false,
            'transportadora' => true,
            'ativo' => true,
        ]);
        $this->createPessoaEndereco($transportadoraAtivaUuid, 'Rondonopolis', 'MT');

        $response = $this->actingAs($user, 'sanctum')
            ->get(
                "/api/comercial/pipelines/{$pipelineUuid}/enviar-email/preview/relacao-clientes"
                . '?relacao_clientes_incluir_postos=1&relacao_clientes_incluir_transportadoras=0'
            );

        $response->assertOk();
        $this->assertStringContainsString('POSTO FLAG PREVIEW', (string) $response->getContent());
        $this->assertStringNotContainsString('TRANSPORTADORA FLAG PREVIEW', (string) $response->getContent());
        $this->assertStringContainsString('Postos ativos', (string) $response->getContent());
        $this->assertStringNotContainsString('Transportadoras ativas', (string) $response->getContent());
    }

    public function test_funil_2_preview_email_pdf_returns_apresentacao_comercial_pdf_inline(): void
    {
        $fakePdfGenerator = $this->fakePdfGenerator();
        $fakePdfPageAppender = $this->fakePdfPageAppender();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);
        $this->app->instance(PdfPageAppender::class, $fakePdfPageAppender);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'CLIENTE PREVIEW',
            'posto' => true,
            'transportadora' => false,
        ]);
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);
        $empresaUuid = $this->createEmpresa();
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'PRODUTO PREVIEW');
        $planoUuid = $this->createPlanoPagamentoRow('PLANO PREVIEW', 2, 30);
        $tipoFaturamentoUuid = $this->createTipoFaturamentoRow('SEMANAL', [
            ['dia' => 2, 'plano_pagamento_uuid' => $planoUuid],
            ['dia' => 5, 'plano_pagamento_uuid' => $planoUuid],
        ]);
        $this->attachProdutoToPipeline($pipelineUuid, $produtoUuid, $planoUuid, $tipoFaturamentoUuid, '5.25');

        $response = $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/pipelines/{$pipelineUuid}/enviar-email/preview/apresentacao-comercial");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'inline; filename=\"apresentacao-comercial-proposta.pdf\"');
        $this->assertStringContainsString('Apresentação Aproms Posto.pdf', (string) $response->getContent());
        $this->assertStringContainsString('CLIENTE PREVIEW', (string) $response->getContent());
        $this->assertStringContainsString('PRODUTO PREVIEW', (string) $response->getContent());
        $this->assertStringContainsString('SEMANAL', (string) $response->getContent());
    }

    public function test_funil_2_preview_email_pdf_returns_422_for_invalid_tipo_or_invalid_funil(): void
    {
        $fakePdfGenerator = $this->fakePdfGenerator();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();

        $pipelineFunil2 = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);

        $pipelineFunil3 = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 3,
        ]);

        $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/pipelines/{$pipelineFunil2}/enviar-email/preview/tipo-invalido")
            ->assertStatus(422)
            ->assertJsonPath('message', 'O tipo de preview informado e invalido.');

        $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/pipelines/{$pipelineFunil3}/enviar-email/preview/relacao-clientes")
            ->assertStatus(422)
            ->assertJsonPath('message', 'O preview do e-mail comercial so pode ser gerado quando a pipeline estiver no funil 2.');
    }

    public function test_funil_5_preview_contrato_pdf_returns_inline_pdf(): void
    {
        $fakePdfGenerator = $this->fakePdfGenerator();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'CLIENTE CONTRATO PREVIEW',
            'posto' => true,
            'transportadora' => false,
        ]);
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 5,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/pipelines/{$pipelineUuid}/contrato/preview");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', "inline; filename=\"contrato-pipeline-{$pipelineUuid}.pdf\"");
        $this->assertStringContainsString('Contrato Comercial', (string) $response->getContent());
        $this->assertStringContainsString('CLIENTE CONTRATO PREVIEW', (string) $response->getContent());
        $this->assertStringContainsString('Nenhum participante cadastrado para assinatura.', (string) $response->getContent());
    }

    public function test_funil_5_preview_contrato_pdf_returns_422_when_pipeline_is_not_in_funil_5(): void
    {
        $fakePdfGenerator = $this->fakePdfGenerator();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $response = $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/pipelines/{$pipelineUuid}/contrato/preview");

        $response->assertStatus(422)
            ->assertJsonPath('message', 'O preview do contrato so pode ser gerado quando a pipeline estiver no funil 5.');
    }

    public function test_funil_5_upserts_contrato_participantes_and_creates_people(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipelineRow(['funil' => 5]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pipelines/{$pipelineUuid}/contrato/participantes", [
                'participantes' => [
                    [
                        'tipo' => 'REPRESENTANTE_LEGAL',
                        'nome' => 'Joao Representante',
                        'cpf_cnpj' => '123.456.789-01',
                        'email' => 'joao.representante@example.com',
                    ],
                    [
                        'tipo' => 'FIADOR',
                        'nome' => 'Maria Fiadora',
                        'cpf_cnpj' => '12.345.678/0001-90',
                        'email' => 'maria.fiadora@example.com',
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.pipeline_uuid', $pipelineUuid)
            ->assertJsonCount(2, 'data.participantes')
            ->assertJsonPath('data.participantes.0.tipo', 'REPRESENTANTE_LEGAL')
            ->assertJsonPath('data.participantes.0.cpf_cnpj', '12345678901')
            ->assertJsonPath('data.participantes.1.tipo', 'FIADOR')
            ->assertJsonPath('data.participantes.1.cpf_cnpj', '12345678000190');

        $representantePessoaUuid = $response->json('data.participantes.0.pessoa_uuid');
        $fiadorPessoaUuid = $response->json('data.participantes.1.pessoa_uuid');

        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $representantePessoaUuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'representante_legal' => true,
        ]);
        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $fiadorPessoaUuid,
            'cpf_cnpj' => '12345678000190',
            'pf_pj' => 'PJ',
            'fiador' => true,
        ]);
        $this->assertDatabaseHas('crm.email', [
            'pessoa_uuid' => $representantePessoaUuid,
            'email' => 'joao.representante@example.com',
            'principal' => true,
            'ativo' => true,
        ]);
        $this->assertDatabaseHas('comercial.pipeline_contrato_participante', [
            'pipeline_uuid' => $pipelineUuid,
            'pessoa_uuid' => $fiadorPessoaUuid,
            'tipo' => 'FIADOR',
            'email' => 'maria.fiadora@example.com',
        ]);
    }

    public function test_funil_5_upsert_contrato_participantes_reuses_existing_people_without_overwriting_data(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipelineRow(['funil' => 5]);
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'PESSOA EXISTENTE',
            'cpf_cnpj' => '98765432100',
            'pf_pj' => 'PF',
            'fiador' => false,
        ]);
        $this->createPessoaEmail($pessoaUuid, 'email.existente@example.com', true);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pipelines/{$pipelineUuid}/contrato/participantes", [
                'participantes' => [
                    [
                        'tipo' => 'FIADOR',
                        'nome' => 'Nome Snapshot',
                        'cpf_cnpj' => '987.654.321-00',
                        'email' => 'snapshot@example.com',
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.participantes.0.pessoa_uuid', $pessoaUuid)
            ->assertJsonPath('data.participantes.0.nome', 'NOME SNAPSHOT')
            ->assertJsonPath('data.participantes.0.email', 'snapshot@example.com');

        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $pessoaUuid,
            'nome' => 'PESSOA EXISTENTE',
            'cpf_cnpj' => '98765432100',
            'fiador' => true,
        ]);
        $this->assertDatabaseHas('crm.email', [
            'pessoa_uuid' => $pessoaUuid,
            'email' => 'email.existente@example.com',
        ]);
        $this->assertDatabaseMissing('crm.email', [
            'pessoa_uuid' => $pessoaUuid,
            'email' => 'snapshot@example.com',
        ]);
    }

    public function test_funil_5_contrato_participantes_respects_pipeline_and_contract_status_rules(): void
    {
        $user = $this->createAuthenticatedUser();
        $payload = [
            'participantes' => [
                [
                    'tipo' => 'FIADOR',
                    'nome' => 'Fiador Status',
                    'cpf_cnpj' => '12345678909',
                    'email' => 'fiador.status@example.com',
                ],
            ],
        ];

        $pipelineFunil4 = $this->createPipelineRow(['funil' => 4]);
        $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pipelines/{$pipelineFunil4}/contrato/participantes", $payload)
            ->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Os participantes do contrato so podem ser gerenciados quando a pipeline estiver no funil 5.'
            );

        $pipelineInativa = $this->createPipelineRow(['funil' => 5, 'ativo' => false]);
        $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pipelines/{$pipelineInativa}/contrato/participantes", $payload)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Os participantes do contrato so podem ser gerenciados para pipeline ativa.');

        foreach (['sent', 'delivered', 'completed'] as $status) {
            $pipelineUuid = $this->createPipelineRow(['funil' => 5]);
            $this->createPipelineContratoRow($pipelineUuid, ['status' => $status]);

            $this->actingAs($user, 'sanctum')
                ->putJson("/api/comercial/pipelines/{$pipelineUuid}/contrato/participantes", $payload)
                ->assertStatus(422)
                ->assertJsonPath(
                    'message',
                    'Os participantes do contrato nao podem ser alterados enquanto o contrato estiver em andamento ou concluido.'
                );
        }

        $pipelineDeclined = $this->createPipelineRow(['funil' => 5]);
        $this->createPipelineContratoRow($pipelineDeclined, ['status' => 'declined']);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pipelines/{$pipelineDeclined}/contrato/participantes", $payload)
            ->assertOk()
            ->assertJsonPath('data.participantes.0.tipo', 'FIADOR');
    }

    public function test_funil_5_deletes_contrato_participante_without_removing_crm_person(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipelineRow(['funil' => 5]);
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'FIADOR DELETE',
            'cpf_cnpj' => '12345678910',
            'pf_pj' => 'PF',
            'fiador' => true,
        ]);
        $participanteUuid = $this->createContratoParticipante(
            $pipelineUuid,
            'FIADOR',
            'Fiador Delete',
            '12345678910',
            'fiador.delete@example.com',
            $pessoaUuid
        );

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/pipelines/{$pipelineUuid}/contrato/participantes/{$participanteUuid}")
            ->assertNoContent();

        $this->assertDatabaseMissing('comercial.pipeline_contrato_participante', [
            'uuid' => $participanteUuid,
        ]);
        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => '12345678910',
            'fiador' => true,
        ]);
        $this->assertDatabaseHas('comercial.pipeline_log', [
            'pipeline_uuid' => $pipelineUuid,
            'usuario_uuid' => $user->uuid,
            'acao' => 'delete',
            'entidade' => 'pipeline_contrato_participante',
            'entidade_uuid' => $participanteUuid,
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}/contrato/participantes")
            ->assertOk()
            ->assertJsonPath('data.pipeline_uuid', $pipelineUuid)
            ->assertJsonCount(0, 'data.participantes');

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}")
            ->assertOk()
            ->assertJsonCount(0, 'data.contrato.participantes');
    }

    public function test_funil_5_delete_contrato_participante_returns_404_when_participant_does_not_belong_to_pipeline(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipelineRow(['funil' => 5]);
        $otherPipelineUuid = $this->createPipelineRow(['funil' => 5]);
        $participanteUuid = $this->createContratoParticipante(
            $otherPipelineUuid,
            'REPRESENTANTE_LEGAL',
            'Representante Externo',
            '12345678912',
            'representante.externo@example.com'
        );

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/pipelines/{$pipelineUuid}/contrato/participantes/{$participanteUuid}")
            ->assertNotFound();
    }

    public function test_funil_5_delete_contrato_participante_respects_pipeline_and_contract_status_rules(): void
    {
        $user = $this->createAuthenticatedUser();

        $pipelineFunil4 = $this->createPipelineRow(['funil' => 4]);
        $participanteFunil4 = $this->createContratoParticipante(
            $pipelineFunil4,
            'FIADOR',
            'Fiador Funil 4',
            '12345678913',
            'fiador.funil4@example.com'
        );

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/pipelines/{$pipelineFunil4}/contrato/participantes/{$participanteFunil4}")
            ->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Os participantes do contrato so podem ser gerenciados quando a pipeline estiver no funil 5.'
            );

        $pipelineInativa = $this->createPipelineRow(['funil' => 5, 'ativo' => false]);
        $participanteInativo = $this->createContratoParticipante(
            $pipelineInativa,
            'FIADOR',
            'Fiador Inativo',
            '12345678914',
            'fiador.inativo@example.com'
        );

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/pipelines/{$pipelineInativa}/contrato/participantes/{$participanteInativo}")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Os participantes do contrato so podem ser gerenciados para pipeline ativa.');

        foreach (['sent' => '12345678915', 'delivered' => '12345678916', 'completed' => '12345678917'] as $status => $cpfCnpj) {
            $pipelineUuid = $this->createPipelineRow(['funil' => 5]);
            $participanteUuid = $this->createContratoParticipante(
                $pipelineUuid,
                'FIADOR',
                'Fiador Status ' . $status,
                $cpfCnpj,
                'fiador.status.' . $status . '@example.com'
            );
            $this->createPipelineContratoRow($pipelineUuid, ['status' => $status]);

            $this->actingAs($user, 'sanctum')
                ->deleteJson("/api/comercial/pipelines/{$pipelineUuid}/contrato/participantes/{$participanteUuid}")
                ->assertStatus(422)
                ->assertJsonPath(
                    'message',
                    'Os participantes do contrato nao podem ser alterados enquanto o contrato estiver em andamento ou concluido.'
                );
        }
    }

    public function test_show_returns_contrato_participantes_before_contract_is_sent(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();
        $this->createPessoaEndereco($pessoaUuid, 'Cuiaba', 'MT');
        $pipelineUuid = $this->createPipelineRow([
            'funil' => 5,
            'pessoa_uuid' => $pessoaUuid,
        ]);
        $participanteUuid = $this->createContratoParticipante(
            $pipelineUuid,
            'REPRESENTANTE_LEGAL',
            'Representante Show',
            '12345678911',
            'representante.show@example.com'
        );

        $listResponse = $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}/contrato/participantes");

        $listResponse->assertOk()
            ->assertJsonPath('data.pipeline_uuid', $pipelineUuid)
            ->assertJsonPath('data.participantes.0.uuid', $participanteUuid);

        $this->assertIsString($listResponse->json('data.participantes.0.pessoa_uuid'));

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}");

        $response->assertOk()
            ->assertJsonPath('data.contrato.status', null)
            ->assertJsonPath('data.contrato.assinado_em', null)
            ->assertJsonPath('data.contrato.cidade', 'Cuiaba')
            ->assertJsonPath('data.contrato.estado', 'MT')
            ->assertJsonPath('data.contrato.participantes.0.uuid', $participanteUuid)
            ->assertJsonPath('data.contrato.participantes.0.tipo', 'REPRESENTANTE_LEGAL')
            ->assertJsonPath('data.contrato.participantes.0.email', 'representante.show@example.com');
    }

    public function test_funil_2_enviar_email_accepts_only_relacao_clientes_pdf(): void
    {
        Queue::fake();

        $fakePdfGenerator = $this->fakePdfGenerator();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);
        $this->createPessoaEmail($pessoaUuid, 'principal@example.com', true);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/enviar-email", [
                'enviar_relacao_clientes_pdf' => true,
                'enviar_apresentacao_comercial_pdf' => false,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.anexos.enviar_relacao_clientes_pdf', true)
            ->assertJsonPath('data.anexos.enviar_apresentacao_comercial_pdf', false)
            ->assertJsonCount(1, 'data.anexos.arquivos');

        Queue::assertPushed(SendEmailJob::class, fn (SendEmailJob $job): bool => count($job->payload['attachments'] ?? []) === 1);
    }

    public function test_funil_2_enviar_email_filters_relacao_clientes_pdf_by_tipo_flags(): void
    {
        Queue::fake();

        $fakePdfGenerator = $this->fakePdfGenerator();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);
        $this->createPessoaEmail($pessoaUuid, 'principal@example.com', true);

        $postoAtivoUuid = $this->createPessoaCard([
            'nome' => 'POSTO FLAG EMAIL',
            'posto' => true,
            'transportadora' => false,
            'ativo' => true,
        ]);
        $this->createPessoaEndereco($postoAtivoUuid, 'Cuiaba', 'MT');

        $transportadoraAtivaUuid = $this->createPessoaCard([
            'nome' => 'TRANSPORTADORA FLAG EMAIL',
            'posto' => false,
            'transportadora' => true,
            'ativo' => true,
        ]);
        $this->createPessoaEndereco($transportadoraAtivaUuid, 'Rondonopolis', 'MT');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/enviar-email", [
                'enviar_relacao_clientes_pdf' => true,
                'enviar_apresentacao_comercial_pdf' => false,
                'relacao_clientes_incluir_postos' => false,
                'relacao_clientes_incluir_transportadoras' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.anexos.relacao_clientes_incluir_postos', false)
            ->assertJsonPath('data.anexos.relacao_clientes_incluir_transportadoras', true)
            ->assertJsonCount(1, 'data.anexos.arquivos');

        Queue::assertPushed(SendEmailJob::class, function (SendEmailJob $job): bool {
            $attachments = $job->payload['attachments'] ?? [];
            $relacaoContent = base64_decode($attachments[0]['content_base64'] ?? '', true);

            $this->assertIsString($relacaoContent);
            $this->assertStringContainsString('TRANSPORTADORA FLAG EMAIL', $relacaoContent);
            $this->assertStringNotContainsString('POSTO FLAG EMAIL', $relacaoContent);
            $this->assertStringContainsString('Transportadoras ativas', $relacaoContent);
            $this->assertStringNotContainsString('Postos ativos', $relacaoContent);

            return true;
        });
    }

    public function test_funil_2_enviar_email_accepts_only_apresentacao_comercial_pdf(): void
    {
        Queue::fake();

        $fakePdfGenerator = $this->fakePdfGenerator();
        $fakePdfPageAppender = $this->fakePdfPageAppender();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);
        $this->app->instance(PdfPageAppender::class, $fakePdfPageAppender);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);
        $this->createPessoaEmail($pessoaUuid, 'principal@example.com', true);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/enviar-email", [
                'enviar_relacao_clientes_pdf' => false,
                'enviar_apresentacao_comercial_pdf' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.anexos.enviar_relacao_clientes_pdf', false)
            ->assertJsonPath('data.anexos.enviar_apresentacao_comercial_pdf', true)
            ->assertJsonCount(1, 'data.anexos.arquivos');

        Queue::assertPushed(SendEmailJob::class, function (SendEmailJob $job): bool {
            $attachments = $job->payload['attachments'] ?? [];

            return count($attachments) === 1
                && ($attachments[0]['filename'] ?? null) === 'apresentacao-comercial-proposta.pdf';
        });
    }

    public function test_funil_2_enviar_email_renders_html_message_without_exposing_tags_in_text_part(): void
    {
        Queue::fake();

        $fakePdfGenerator = $this->fakePdfGenerator();
        $fakePdfPageAppender = $this->fakePdfPageAppender();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);
        $this->app->instance(PdfPageAppender::class, $fakePdfPageAppender);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'POSTO HTML',
        ]);
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);
        $this->createPessoaEmail($pessoaUuid, 'principal@example.com', true);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/enviar-email", [
                'mensagem' => '<p>Prezados(as),</p><p><strong>Segue</strong> o material comercial.</p><script>alert(1)</script>',
            ]);

        $response->assertOk();

        Queue::assertPushed(SendEmailJob::class, function (SendEmailJob $job): bool {
            $html = (string) ($job->payload['content']['html'] ?? '');
            $text = (string) ($job->payload['content']['text'] ?? '');

            $this->assertStringContainsString('<p>Prezados(as),</p>', $html);
            $this->assertStringContainsString('<p><strong>Segue</strong> o material comercial.</p>', $html);
            $this->assertStringNotContainsString('&lt;p&gt;', $html);
            $this->assertStringNotContainsString('<script', $html);

            $this->assertStringContainsString('Prezados(as),', $text);
            $this->assertStringContainsString('Segue o material comercial.', $text);
            $this->assertStringNotContainsString('<p>', $text);
            $this->assertStringNotContainsString('<strong>', $text);
            $this->assertStringNotContainsString('alert(1)', $text);

            return true;
        });
    }

    public function test_funil_2_enviar_email_enqueues_new_send_when_same_payload_is_sent_twice(): void
    {
        Queue::fake();

        $fakePdfGenerator = $this->fakePdfGenerator();
        $fakePdfPageAppender = $this->fakePdfPageAppender();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);
        $this->app->instance(PdfPageAppender::class, $fakePdfPageAppender);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'POSTO REENVIO',
        ]);
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);
        $this->createPessoaEmail($pessoaUuid, 'principal@example.com', true);

        $payload = [
            'assunto' => 'Apresentacao Comercial',
            'enviar_relacao_clientes_pdf' => true,
            'enviar_apresentacao_comercial_pdf' => true,
            'mensagem' => '<p>Prezados(as),</p><p>Segue o material comercial conforme alinhado.</p>',
        ];

        $firstResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/enviar-email", $payload);

        $secondResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/enviar-email", $payload);

        $firstResponse->assertOk()
            ->assertJsonPath('data.envio.queued', 1);

        $secondResponse->assertOk()
            ->assertJsonPath('data.envio.queued', 1);

        Queue::assertPushed(SendEmailJob::class, 2);

        $campaigns = DB::table('email.campaigns')->get(['correlation_id']);

        $this->assertCount(2, $campaigns);
        $this->assertNotSame($campaigns[0]->correlation_id, $campaigns[1]->correlation_id);
    }

    public function test_funil_2_preview_email_pdf_uses_transportadora_base_pdf_when_pipeline_is_transportadora(): void
    {
        $fakePdfGenerator = $this->fakePdfGenerator();
        $fakePdfPageAppender = $this->fakePdfPageAppender();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);
        $this->app->instance(PdfPageAppender::class, $fakePdfPageAppender);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'CLIENTE TRANSPORTADORA',
            'transportadora' => true,
            'posto' => false,
        ]);
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/pipelines/{$pipelineUuid}/enviar-email/preview/apresentacao-comercial");

        $response->assertOk();
        $this->assertStringContainsString('Apresentação Aproms Transportadora.pdf', (string) $response->getContent());
        $this->assertStringContainsString('CLIENTE TRANSPORTADORA', (string) $response->getContent());
    }

    public function test_funil_2_enviar_email_returns_422_when_both_pdf_flags_are_false(): void
    {
        Queue::fake();

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);
        $this->createPessoaEmail($pessoaUuid, 'principal@example.com', true);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/enviar-email", [
                'enviar_relacao_clientes_pdf' => false,
                'enviar_apresentacao_comercial_pdf' => false,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Selecione ao menos um PDF para envio.');

        Queue::assertNothingPushed();
    }

    public function test_funil_2_enviar_email_returns_422_when_relacao_cliente_tipo_flags_are_false(): void
    {
        Queue::fake();

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);
        $this->createPessoaEmail($pessoaUuid, 'principal@example.com', true);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/enviar-email", [
                'enviar_relacao_clientes_pdf' => true,
                'enviar_apresentacao_comercial_pdf' => false,
                'relacao_clientes_incluir_postos' => false,
                'relacao_clientes_incluir_transportadoras' => false,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Selecione ao menos um tipo de cliente para a relacao de clientes.');

        Queue::assertNothingPushed();
    }

    public function test_funil_2_enviar_email_returns_422_without_principal_email(): void
    {
        Queue::fake();

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/enviar-email", []);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Nenhum e-mail principal ativo foi encontrado para a pessoa da pipeline.');

        Queue::assertNothingPushed();
    }

    public function test_funil_2_enviar_email_returns_422_outside_funil_2_or_when_pipeline_is_inactive(): void
    {
        Queue::fake();

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();
        $this->createPessoaEmail($pessoaUuid, 'principal@example.com', true);

        $pipelineForaDoFunil = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 3,
        ]);

        $pipelineInativa = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 2,
            'ativo' => false,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineForaDoFunil}/enviar-email", [])
            ->assertStatus(422)
            ->assertJsonPath('message', 'O e-mail comercial so pode ser enviado quando a pipeline estiver no funil 2.');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineInativa}/enviar-email", [])
            ->assertStatus(422)
            ->assertJsonPath('message', 'O e-mail comercial so pode ser enviado para pipeline ativa.');

        Queue::assertNothingPushed();
    }

    public function test_update_returns_422_when_pipeline_is_not_in_funil_4(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", []);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'O pipeline nao pode ser alterado neste funil.');
    }

    public function test_update_returns_422_when_funil_2_requires_specific_product_routes(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", []);

        $response->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Os produtos da proposta devem ser gerenciados pelas rotas especificas de criacao e exclusao.'
            );
    }

    public function test_funil_2_store_produto_creates_specific_item_with_detail_and_logs(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);

        $empresaUuid = $this->createEmpresa();
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'PRODUTO A');
        $planoUuid = $this->createPlanoPagamentoRow('PLANO A', 2, 30);
        $tipoFaturamentoUuid = $this->createTipoFaturamentoRow('SEMANAL', [2, 5]);
        $financialConfig = $this->defaultFinancialConfig();

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/comercial/pipelines/{$pipelineUuid}/produtos", [
            'produto_servicos_uuid' => $produtoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => 5.25,
            'taxa_pagamento_agencia' => 1.75,
            ...$financialConfig,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'PRODUTO A')
            ->assertJsonPath('data.taxa', 5.25)
            ->assertJsonPath('data.taxa_pagamento_agencia', 1.75)
            ->assertJsonPath('data.tipo_faturamento', 'SEMANAL')
            ->assertJsonPath('data.autor', $user->nome);

        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/',
            (string) $response->json('data.data')
        );

        $pipelineProdutoUuid = $response->json('data.uuid');

        $this->assertDatabaseHas('comercial.pipeline_produto', [
            'uuid' => $pipelineProdutoUuid,
            'pipeline_uuid' => $pipelineUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_produto_detalhe', [
            'pipeline_produto_uuid' => $pipelineProdutoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => 5.25,
            'taxa_pagamento_agencia' => 1.75,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_log', [
            'pipeline_uuid' => $pipelineUuid,
            'entidade' => 'pipeline_produto',
            'entidade_uuid' => $pipelineProdutoUuid,
            'acao' => 'create',
        ]);

        $this->assertDatabaseHas('comercial.pipeline_log', [
            'pipeline_uuid' => $pipelineUuid,
            'entidade' => 'pipeline_produto_detalhe',
            'acao' => 'create',
        ]);
    }

    public function test_funil_2_store_produto_returns_422_for_duplicate_active_produto_servico(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);

        $empresaUuid = $this->createEmpresa();
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'PRODUTO DUPLICADO');
        $planoUuid = $this->createPlanoPagamentoRow('PLANO A', 2, 30);
        $tipoFaturamentoUuid = $this->createTipoFaturamentoRow('SEMANAL', [2, 5]);
        $financialConfig = $this->defaultFinancialConfig();

        $this->attachProdutoToPipeline(
            $pipelineUuid,
            $produtoUuid,
            $planoUuid,
            $tipoFaturamentoUuid,
            '5.25',
            $financialConfig
        );

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/comercial/pipelines/{$pipelineUuid}/produtos", [
            'produto_servicos_uuid' => $produtoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => 7.50,
            'taxa_pagamento_agencia' => 1.75,
            ...$financialConfig,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Nao e permitido repetir o mesmo produto/servico na pipeline.');
    }

    public function test_funil_2_store_produto_returns_422_when_tipo_faturamento_has_no_plano_configurado(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);

        $empresaUuid = $this->createEmpresa();
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'PRODUTO LEGADO');
        $tipoFaturamentoUuid = $this->createTipoFaturamento();
        $financialConfig = $this->defaultFinancialConfig();

        DB::table('comercial.tipo_faturamento_dias')->insert([
            'uuid' => (string) Str::uuid(),
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'plano_pagamento_uuid' => null,
            'dias' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/comercial/pipelines/{$pipelineUuid}/produtos", [
            'produto_servicos_uuid' => $produtoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => 7.50,
            'taxa_pagamento_agencia' => 1.75,
            ...$financialConfig,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath(
                'message',
                'O tipo de faturamento informado nao possui plano de pagamento configurado em todos os dias.'
            );
    }

    public function test_funil_2_store_produto_allows_missing_taxa_pagamento_agencia_for_posto_pipeline(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline([
            'transportadora' => false,
            'posto' => true,
        ]);
        $this->advanceFunil($user, $pipelineUuid, 2);

        $empresaUuid = $this->createEmpresa();
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'PRODUTO POSTO SEM TAXA AGENCIA');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoRow('SEMANAL', [2, 5]);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/comercial/pipelines/{$pipelineUuid}/produtos", [
            'produto_servicos_uuid' => $produtoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => 7.50,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'PRODUTO POSTO SEM TAXA AGENCIA')
            ->assertJsonPath('data.taxa', 7.5)
            ->assertJsonPath('data.taxa_pagamento_agencia', null);

        $this->assertDatabaseHas('comercial.pipeline_produto_detalhe', [
            'pipeline_produto_uuid' => $response->json('data.uuid'),
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => 7.50,
            'taxa_pagamento_agencia' => null,
        ]);
    }

    public function test_funil_2_store_produto_ignores_taxa_pagamento_agencia_for_posto_pipeline(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline([
            'transportadora' => false,
            'posto' => true,
        ]);
        $this->advanceFunil($user, $pipelineUuid, 2);

        $empresaUuid = $this->createEmpresa();
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'PRODUTO POSTO IGNORA TAXA AGENCIA');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoRow('SEMANAL', [2, 5]);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/comercial/pipelines/{$pipelineUuid}/produtos", [
            'produto_servicos_uuid' => $produtoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => 7.50,
            'taxa_pagamento_agencia' => 1.75,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'PRODUTO POSTO IGNORA TAXA AGENCIA')
            ->assertJsonPath('data.taxa', 7.5)
            ->assertJsonPath('data.taxa_pagamento_agencia', null);

        $this->assertDatabaseHas('comercial.pipeline_produto_detalhe', [
            'pipeline_produto_uuid' => $response->json('data.uuid'),
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => 7.50,
            'taxa_pagamento_agencia' => null,
        ]);
    }

    public function test_funil_2_store_produto_returns_422_when_taxa_pagamento_agencia_is_missing_for_transportadora_pipeline(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);

        $empresaUuid = $this->createEmpresa();
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'PRODUTO SEM TAXA AGENCIA');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoRow('SEMANAL', [2, 5]);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/comercial/pipelines/{$pipelineUuid}/produtos", [
            'produto_servicos_uuid' => $produtoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => 7.50,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['taxa_pagamento_agencia']);
    }

    public function test_funil_2_store_produto_returns_422_when_taxa_pagamento_agencia_is_invalid(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);

        $empresaUuid = $this->createEmpresa();
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'PRODUTO TAXA INVALIDA');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoRow('SEMANAL', [2, 5]);
        $financialConfig = $this->defaultFinancialConfig();

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/comercial/pipelines/{$pipelineUuid}/produtos", [
            'produto_servicos_uuid' => $produtoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => 7.50,
            'taxa_pagamento_agencia' => 'invalida',
            ...$financialConfig,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['taxa_pagamento_agencia']);
    }

    public function test_funil_2_destroy_produto_soft_deletes_specific_item_and_logs_delete(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);

        $empresaUuid = $this->createEmpresa();
        $produtoServicoUuid = $this->createProdutoServico($empresaUuid, 'PRODUTO B');
        $planoUuid = $this->createPlanoPagamentoRow('PLANO B', 3, 30);
        $tipoFaturamentoUuid = $this->createTipoFaturamentoRow('QUINZENAL', [1, 4]);
        $pipelineProdutoUuid = $this->attachProdutoToPipeline(
            $pipelineUuid,
            $produtoServicoUuid,
            $planoUuid,
            $tipoFaturamentoUuid,
            '7.50'
        );

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/pipelines/{$pipelineUuid}/produtos/{$pipelineProdutoUuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.pipeline_produto', [
            'uuid' => $pipelineProdutoUuid,
            'pipeline_uuid' => $pipelineUuid,
        ]);

        $this->assertSoftDeleted('comercial.pipeline_produto_detalhe', [
            'pipeline_produto_uuid' => $pipelineProdutoUuid,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_log', [
            'pipeline_uuid' => $pipelineUuid,
            'entidade' => 'pipeline_produto',
            'entidade_uuid' => $pipelineProdutoUuid,
            'acao' => 'delete',
        ]);

        $this->assertDatabaseHas('comercial.pipeline_log', [
            'pipeline_uuid' => $pipelineUuid,
            'entidade' => 'pipeline_produto_detalhe',
            'acao' => 'delete',
        ]);
    }

    public function test_funil_4_updates_credit_analysis_and_parecer_route_returns_to_funil_3_when_motivo_alterar_documentacao(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $tipoUuid = $this->createPipelineDocumentoTipoRow('CONTRATO DE ANÁLISE', false, 1);
        $documentoResponse = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/documentos", [
            'documentos' => [
                $tipoUuid => UploadedFile::fake()->create('contrato-analise.pdf', 20, 'application/pdf'),
            ],
        ]);
        $documentoResponse->assertCreated();
        $documentoUuid = $documentoResponse->json('data.0.arquivos.0.uuid');
        $this->advanceFunil($user, $pipelineUuid, 4);

        $response = $this->actingAs($user, 'sanctum')->put("/api/comercial/pipelines/{$pipelineUuid}", [
            'analise_financeira' => 'Fluxo de caixa aprovado',
            'parecer_juridico' => 'Sem restricoes documentais',
            'analise_risco' => 'Risco baixo',
            'analise_contabil' => 'Balanco patrimonial compativel com a operacao.',
            'limite_desejado' => '150000.00',
            'parecer_analise' => 'APROVADO',
            'observacoes_finais' => 'Ajustar documento social',
            'referencias_comerciais' => json_encode([
                [
                    'empresa' => 'Fornecedor X',
                    'nome' => 'Maria',
                    'telefone' => '65999999999',
                    'funcao' => 'Financeiro',
                ],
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
            'anexos_analise_contabil' => [
                UploadedFile::fake()->create('contabil.pdf', 50, 'application/pdf'),
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.funil', 4)
            ->assertJsonPath('data.analise_credito.analise_contabil', 'Balanco patrimonial compativel com a operacao.')
            ->assertJsonPath('data.analise_credito.limite_desejado', '150000.00')
            ->assertJsonPath('data.analise_credito.parecer_analise', 'APROVADO')
            ->assertJsonPath('data.analise_credito.observacoes_finais', 'Ajustar documento social')
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao', null)
            ->assertJsonCount(1, 'data.analise_credito.referencias_comerciais')
            ->assertJsonCount(1, 'data.analise_credito.anexos.analise_financeira')
            ->assertJsonCount(1, 'data.analise_credito.anexos.parecer_juridico')
            ->assertJsonCount(1, 'data.analise_credito.anexos.analise_risco')
            ->assertJsonCount(1, 'data.analise_credito.anexos.analise_contabil');

        $analiseCreditoUuid = DB::table('comercial.analise_credito')
            ->where('pipeline_uuid', $pipelineUuid)
            ->value('uuid');

        $this->assertDatabaseHas('comercial.analise_credito', [
            'uuid' => $analiseCreditoUuid,
            'pipeline_uuid' => $pipelineUuid,
            'analise_contabil' => 'Balanco patrimonial compativel com a operacao.',
            'limite_desejado' => '150000.00',
            'parecer_analise' => 'APROVADO',
        ]);

        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'funil' => 4,
            'ativo' => true,
        ]);

        $this->assertDatabaseCount('faturamento.parametros_fatura', 0);

        $analiseFinanceiraUuid = DB::table('comercial.analise_credito_anexo')
            ->where('analise_credito_uuid', $analiseCreditoUuid)
            ->where('pasta', 'like', '%analise-financeira/%')
            ->value('uuid');

        $parecerJuridicoUuid = DB::table('comercial.analise_credito_anexo')
            ->where('analise_credito_uuid', $analiseCreditoUuid)
            ->where('pasta', 'like', '%parecer-juridico/%')
            ->value('uuid');

        $analiseRiscoUuid = DB::table('comercial.analise_credito_anexo')
            ->where('analise_credito_uuid', $analiseCreditoUuid)
            ->where('pasta', 'like', '%analise-risco/%')
            ->value('uuid');

        $analiseContabilUuid = DB::table('comercial.analise_credito_anexo')
            ->where('analise_credito_uuid', $analiseCreditoUuid)
            ->where('pasta', 'like', '%analise-contabil/%')
            ->value('uuid');

        $this->assertSame(
            [$analiseFinanceiraUuid],
            $response->json('data.analise_credito.anexos.analise_financeira')
        );
        $this->assertSame(
            [$parecerJuridicoUuid],
            $response->json('data.analise_credito.anexos.parecer_juridico')
        );
        $this->assertSame(
            [$analiseRiscoUuid],
            $response->json('data.analise_credito.anexos.analise_risco')
        );
        $this->assertSame(
            [$analiseContabilUuid],
            $response->json('data.analise_credito.anexos.analise_contabil')
        );
        $this->assertIsString($response->json('data.analise_credito.anexos.analise_financeira.0'));
        $this->assertNull(data_get($response->json(), 'data.analise_credito.anexos.analise_financeira.0.pasta'));
        $this->assertNull(data_get($response->json(), 'data.analise_credito.anexos.analise_financeira.0.created_at'));

        $parecerResponse = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao", [
                'parecer' => 'ALTERAR',
                'motivo_alterar' => 'ALTERACAO_DOCUMENTACAO',
                'observacoes' => 'Necessario complementar o contrato social antes de seguir.',
            ]);

        $parecerResponse->assertOk()
            ->assertJsonPath('data.funil', 3)
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.parecer', 'ALTERAR')
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.motivo_alterar', 'ALTERACAO_DOCUMENTACAO')
            ->assertJsonPath(
                'data.analise_credito.parecer_alta_direcao.observacoes',
                'Necessario complementar o contrato social antes de seguir.'
            )
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.motivo_reprovacao_uuid', null);

        $showResponse = $this->actingAs($user, 'sanctum')->getJson("/api/comercial/pipelines/{$pipelineUuid}");

        $showResponse->assertOk()
            ->assertJsonPath('data.documentos.0.tipo_uuid', $tipoUuid)
            ->assertJsonPath('data.documentos.0.arquivos.0.uuid', $documentoUuid)
            ->assertJsonPath('data.analise_credito.analise_contabil', 'Balanco patrimonial compativel com a operacao.')
            ->assertJsonPath('data.analise_credito.limite_desejado', '150000.00')
            ->assertJsonPath('data.analise_credito.parecer_analise', 'APROVADO')
            ->assertJsonPath('data.analise_credito.observacoes_finais', 'Ajustar documento social')
            ->assertJsonPath('data.analise_credito.anexos.analise_financeira.0', $analiseFinanceiraUuid)
            ->assertJsonPath('data.analise_credito.anexos.parecer_juridico.0', $parecerJuridicoUuid)
            ->assertJsonPath('data.analise_credito.anexos.analise_risco.0', $analiseRiscoUuid)
            ->assertJsonPath('data.analise_credito.anexos.analise_contabil.0', $analiseContabilUuid)
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.parecer', 'ALTERAR')
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.motivo_alterar', 'ALTERACAO_DOCUMENTACAO')
            ->assertJsonPath(
                'data.analise_credito.parecer_alta_direcao.observacoes',
                'Necessario complementar o contrato social antes de seguir.'
            )
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.motivo_reprovacao_uuid', null);

        $this->assertIsString($showResponse->json('data.analise_credito.anexos.analise_financeira.0'));
        $this->assertNull(data_get($showResponse->json(), 'data.analise_credito.anexos.analise_financeira.0.pasta'));
        $this->assertNull(data_get($showResponse->json(), 'data.analise_credito.anexos.analise_financeira.0.created_at'));

        $this->assertSame($analiseCreditoUuid, DB::table('comercial.analise_credito')
            ->where('pipeline_uuid', $pipelineUuid)
            ->value('uuid'));

        $this->assertDatabaseHas('comercial.transacoes_funil', [
            'pipeline_uuid' => $pipelineUuid,
            'funil' => 3,
        ]);

        $this->assertDatabaseCount('faturamento.parametros_fatura', 0);
    }

    public function test_funil_4_downloads_analise_credito_anexo(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $response = $this->actingAs($user, 'sanctum')->put("/api/comercial/pipelines/{$pipelineUuid}", [
            'analise_financeira' => 'Fluxo de caixa aprovado',
            'anexos_analise_financeira' => [
                UploadedFile::fake()->create('analise.pdf', 50, 'application/pdf'),
            ],
        ]);

        $response->assertOk();

        $anexoUuid = $response->json('data.analise_credito.anexos.analise_financeira.0');
        $path = DB::table('comercial.analise_credito_anexo')
            ->where('uuid', $anexoUuid)
            ->value('pasta');

        Storage::disk((string) config('filesystems.default'))->assertExists($path);

        $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/pipelines/{$pipelineUuid}/analise-credito/anexos/{$anexoUuid}/download")
            ->assertOk();
    }

    public function test_funil_4_update_rejects_parecer_alta_direcao_in_payload(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'parecer_alta_direcao' => [
                'parecer' => 'APROVADO',
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('parecer_alta_direcao')
            ->assertJsonPath(
                'errors.parecer_alta_direcao.0',
                'Use a rota de parecer da alta direcao para informar a decisao do funil 4.'
            );
    }

    public function test_funil_4_update_persists_parecer_analise_without_advancing_pipeline_or_effectivating(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $transacoesAntes = DB::table('comercial.transacoes_funil')
            ->where('pipeline_uuid', $pipelineUuid)
            ->count();

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'limite_desejado' => '99999.99',
            'parecer_analise' => 'APROVADO',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.funil', 4)
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.analise_credito.limite_desejado', '99999.99')
            ->assertJsonPath('data.analise_credito.parecer_analise', 'APROVADO')
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao', null);

        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'funil' => 4,
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('comercial.analise_credito', [
            'pipeline_uuid' => $pipelineUuid,
            'limite_desejado' => '99999.99',
            'parecer_analise' => 'APROVADO',
        ]);

        $this->assertSame(
            $transacoesAntes,
            DB::table('comercial.transacoes_funil')
                ->where('pipeline_uuid', $pipelineUuid)
                ->count()
        );

        $this->assertDatabaseCount('faturamento.parametros_fatura', 0);
    }

    public function test_funil_4_update_notifies_active_responsaveis_alta_direcao_with_analysis_summary(): void
    {
        Queue::fake();

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline([
            'nome' => 'POSTO TESTE',
        ]);
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $this->createResponsavelAltaDirecao([
            'nome' => 'DIRETORIA UM',
            'email' => 'diretoria1@example.com',
        ]);
        $this->createResponsavelAltaDirecao([
            'nome' => 'DIRETORIA DOIS',
            'email' => 'diretoria2@example.com',
        ]);

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'limite_desejado' => '150000.00',
            'parecer_analise' => 'APROVADO',
            'observacoes_finais' => 'Aguardando deliberacao final da alta direcao.',
        ]);

        $response->assertOk();

        Queue::assertPushed(SendEmailJob::class, 2);
        Queue::assertPushed(SendEmailJob::class, function (SendEmailJob $job) use ($pipelineUuid): bool {
            $html = (string) ($job->payload['content']['html'] ?? '');
            $text = (string) ($job->payload['content']['text'] ?? '');

            $this->assertStringContainsString('POSTO TESTE', $html);
            $this->assertStringContainsString($pipelineUuid, $html);
            $this->assertStringContainsString('150000.00', $html);
            $this->assertStringContainsString('APROVADO', $html);
            $this->assertStringContainsString('Aguardando deliberacao final da alta direcao.', $html);
            $this->assertStringContainsString('POSTO TESTE', $text);
            $this->assertStringContainsString($pipelineUuid, $text);
            $this->assertStringContainsString('150000.00', $text);
            $this->assertStringContainsString('APROVADO', $text);
            $this->assertStringContainsString('Aguardando deliberacao final da alta direcao.', $text);

            return in_array($job->payload['recipient']['email'], ['diretoria1@example.com', 'diretoria2@example.com'], true);
        });
    }

    public function test_funil_4_update_does_not_notify_inactive_responsaveis_alta_direcao(): void
    {
        Queue::fake();

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $this->createResponsavelAltaDirecao([
            'nome' => 'ATIVO',
            'email' => 'ativo@example.com',
            'ativo' => true,
        ]);
        $this->createResponsavelAltaDirecao([
            'nome' => 'INATIVO',
            'email' => 'inativo@example.com',
            'ativo' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'parecer_analise' => 'REPROVADO',
        ]);

        $response->assertOk();

        Queue::assertPushed(SendEmailJob::class, 1);
        Queue::assertPushed(SendEmailJob::class, fn (SendEmailJob $job): bool => $job->payload['recipient']['email'] === 'ativo@example.com');
        Queue::assertNotPushed(SendEmailJob::class, fn (SendEmailJob $job): bool => $job->payload['recipient']['email'] === 'inativo@example.com');
    }

    public function test_funil_4_update_notifies_again_on_new_update(): void
    {
        Queue::fake();

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $this->createResponsavelAltaDirecao([
            'nome' => 'RESPONSAVEL RECORRENTE',
            'email' => 'recorrente@example.com',
        ]);

        $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'parecer_analise' => 'APROVADO',
        ])->assertOk();

        $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'observacoes_finais' => 'Segunda atualizacao da analise.',
        ])->assertOk();

        Queue::assertPushed(SendEmailJob::class, 2);
    }

    public function test_funil_4_update_with_no_active_responsaveis_does_not_queue_notifications(): void
    {
        Queue::fake();

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $this->createResponsavelAltaDirecao([
            'nome' => 'APENAS INATIVO',
            'email' => 'apenas-inativo@example.com',
            'ativo' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'limite_desejado' => '99999.99',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.analise_credito.limite_desejado', '99999.99');

        Queue::assertNothingPushed();
    }

    public function test_funil_4_update_returns_422_for_invalid_parecer_analise(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'parecer_analise' => 'PENDENTE',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('parecer_analise')
            ->assertJsonPath(
                'errors.parecer_analise.0',
                'O parecer da analise deve ser APROVADO ou REPROVADO.'
            );
    }

    public function test_funil_4_update_returns_422_for_invalid_limite_desejado(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'limite_desejado' => 'invalido',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('limite_desejado')
            ->assertJsonPath(
                'errors.limite_desejado.0',
                'O limite desejado deve ser um numero valido.'
            );
    }

    public function test_funil_4_update_returns_422_when_pipeline_is_inactive(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipelineRow([
            'funil' => 4,
            'ativo' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/comercial/pipelines/{$pipelineUuid}", [
            'analise_financeira' => 'Fluxo de caixa aprovado',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'A pipeline so pode ser alterada quando estiver ativa.');
    }

    public function test_funil_4_only_concludes_with_dedicated_parecer_route(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $empresaUuid = $this->createEmpresa();
        $planoUuid = $this->createPlanoPagamentoRow('PLANO APROVACAO', 2, 30);
        $tipoUuid = $this->createTipoFaturamentoWithDias([2, 5]);
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'FRETE DIGITAL');
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->attachProdutoToPipeline($pipelineUuid, $produtoUuid, $planoUuid, $tipoUuid, '2.75');
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $blocked = $this->actingAs($user, 'sanctum')->patchJson("/api/comercial/pipelines/{$pipelineUuid}/funil", [
            'funil' => 5,
        ]);

        $blocked->assertStatus(422)
            ->assertJsonPath(
                'message',
                'O fechamento da analise de credito deve ser feito pela rota de parecer da alta direcao.'
            );

        $approved = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'APROVADO',
                'observacoes' => 'Aprovado apos consolidacao final da analise.',
            ]
        );

        $approved->assertOk()
            ->assertJsonPath('data.funil', 5)
            ->assertJsonPath('data.analise_credito.analise_contabil', null)
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.parecer', 'APROVADO')
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.motivo_alterar', null)
            ->assertJsonPath(
                'data.analise_credito.parecer_alta_direcao.observacoes',
                'Aprovado apos consolidacao final da analise.'
            )
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.motivo_reprovacao_uuid', null)
            ->assertJsonCount(0, 'data.analise_credito.anexos.analise_contabil');

        $pessoaUuid = DB::table('comercial.pipeline')->where('uuid', $pipelineUuid)->value('pessoa_uuid');

        $this->assertDatabaseHas('faturamento.parametros_fatura', [
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
            'tipo_faturamento_uuid' => $tipoUuid,
            'taxa' => '2.75',
            'taxa_pagamento_agencia' => $this->defaultTaxaPagamentoAgencia(),
            'ativo' => true,
        ]);
    }

    public function test_update_funil_returns_422_when_pipeline_is_inactive(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipelineRow([
            'funil' => 1,
            'ativo' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/comercial/pipelines/{$pipelineUuid}/funil", [
            'funil' => 2,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'A pipeline so pode avancar de funil quando estiver ativa.');
    }

    public function test_update_funil_allows_return_to_previous_funil_while_pipeline_is_active(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);

        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/comercial/pipelines/{$pipelineUuid}/funil", [
            'funil' => 2,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.funil', 2)
            ->assertJsonPath('data.ativo', true);

        $this->assertDatabaseHas('comercial.transacoes_funil', [
            'pipeline_uuid' => $pipelineUuid,
            'funil' => 2,
        ]);
    }

    public function test_update_funil_returns_422_when_trying_to_skip_funis(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/comercial/pipelines/{$pipelineUuid}/funil", [
            'funil' => 3,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'A pipeline so pode mover para o funil anterior ou proximo.');
    }

    public function test_update_funil_returns_422_when_trying_to_return_from_funil_5(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipelineRow([
            'funil' => 5,
            'ativo' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/comercial/pipelines/{$pipelineUuid}/funil", [
            'funil' => 4,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'A pipeline so pode voltar de funil ate a etapa de Analise de Credito.');
    }

    public function test_funil_5_enviar_contrato_envia_para_docusign_e_persiste_registro(): void
    {
        Storage::fake((string) config('filesystems.default', 'local'));

        $fakePdfGenerator = $this->fakePdfGenerator();
        $this->app->instance(PdfGenerator::class, $fakePdfGenerator);

        $docusign = Mockery::mock(DocusignService::class);
        $docusign->shouldReceive('createEnvelope')
            ->once()
            ->withArgs(function (string $pdfBinary, string $filename, string $subject, array $signatarios): bool {
                $this->assertStringContainsString('Contrato Comercial', $pdfBinary);
                $this->assertSame(2, count($signatarios));
                $this->assertSame('representante.assinante@example.com', $signatarios[0]['email']);
                $this->assertSame('fiador.assinante@example.com', $signatarios[1]['email']);
                $this->assertSame('REPRESENTANTE_LEGAL', $signatarios[0]['tipo']);
                $this->assertSame('FIADOR', $signatarios[1]['tipo']);
                $this->assertSame('contrato-pipeline-', substr($filename, 0, 18));
                $this->assertStringContainsString('Contrato Comercial', $subject);

                return true;
            })
            ->andReturn([
                'envelope_id' => 'env-contrato-001',
                'status' => 'sent',
            ]);
        $this->app->instance(DocusignService::class, $docusign);

        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard([
            'nome' => 'CLIENTE CONTRATO',
            'posto' => true,
            'transportadora' => false,
        ]);
        $pipelineUuid = $this->createPipelineRow([
            'pessoa_uuid' => $pessoaUuid,
            'funil' => 5,
        ]);

        $this->createPessoaEmail($pessoaUuid, 'cliente.principal@example.com', true);
        $socioUuid = $this->createSocioPessoa('SOCIO ASSINANTE');
        $this->createPessoaEmail($socioUuid, 'socio.principal@example.com', true);
        $this->createSocioVinculo($pessoaUuid, $socioUuid, 25);
        $this->createContratoParticipante(
            $pipelineUuid,
            'FIADOR',
            'Fiador Assinante',
            '12345678912',
            'fiador.assinante@example.com'
        );
        $this->createContratoParticipante(
            $pipelineUuid,
            'REPRESENTANTE_LEGAL',
            'Representante Assinante',
            '12345678913',
            'representante.assinante@example.com'
        );

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/contrato/enviar");

        $response->assertOk()
            ->assertJsonPath('data.pipeline_uuid', $pipelineUuid)
            ->assertJsonPath('data.envelope_id', 'env-contrato-001')
            ->assertJsonPath('data.status', 'sent');

        $this->assertDatabaseHas('comercial.pipeline_contrato', [
            'pipeline_uuid' => $pipelineUuid,
            'envelope_id' => 'env-contrato-001',
            'status' => 'sent',
        ]);

        $arquivoPath = DB::table('comercial.pipeline_contrato')
            ->where('pipeline_uuid', $pipelineUuid)
            ->value('arquivo_path');

        Storage::disk((string) config('filesystems.default', 'local'))
            ->assertExists($arquivoPath);
    }

    public function test_funil_5_enviar_contrato_returns_422_without_contrato_participantes(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipelineRow(['funil' => 5]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/contrato/enviar");

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Informe ao menos um participante do contrato para enviar para assinatura.');
    }

    public function test_funil_5_enviar_contrato_returns_422_when_pipeline_is_not_in_funil_5(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/comercial/pipelines/{$pipelineUuid}/contrato/enviar");

        $response->assertStatus(422)
            ->assertJsonPath('message', 'O contrato so pode ser enviado quando a pipeline estiver no funil 5.');
    }

    public function test_docusign_webhook_completed_updates_contract_and_advances_pipeline_to_funil_6(): void
    {
        Http::fake();

        $pipelineUuid = $this->createPipelineRow([
            'funil' => 5,
        ]);
        $contratoUuid = $this->createPipelineContratoRow($pipelineUuid, [
            'envelope_id' => 'env-webhook-001',
            'status' => 'sent',
            'assinado_em' => null,
        ]);

        $response = $this->postJson('/api/comercial/docusign/webhook', [
            'envelopeId' => 'env-webhook-001',
            'status' => 'completed',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.updated', true)
            ->assertJsonPath('data.pipeline_uuid', $pipelineUuid)
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('comercial.pipeline_contrato', [
            'uuid' => $contratoUuid,
            'pipeline_uuid' => $pipelineUuid,
            'status' => 'completed',
        ]);

        $this->assertNotNull(
            DB::table('comercial.pipeline_contrato')->where('uuid', $contratoUuid)->value('assinado_em')
        );

        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'funil' => 6,
        ]);

        $this->assertDatabaseHas('comercial.transacoes_funil', [
            'pipeline_uuid' => $pipelineUuid,
            'funil' => 6,
        ]);
    }

    public function test_show_returns_contrato_block_when_pipeline_has_contract(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaCard();
        $this->createPessoaEndereco($pessoaUuid, 'Rondonopolis', 'MT');
        $pipelineUuid = $this->createPipelineRow([
            'funil' => 5,
            'pessoa_uuid' => $pessoaUuid,
        ]);
        $signedAt = Carbon::parse('2026-04-16 14:30:00');

        $this->createPipelineContratoRow($pipelineUuid, [
            'status' => 'completed',
            'assinado_em' => $signedAt,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}");

        $response->assertOk()
            ->assertJsonPath('data.contrato.status', 'completed')
            ->assertJsonPath('data.contrato.assinado_em', $signedAt->toISOString())
            ->assertJsonPath('data.contrato.cidade', 'Rondonopolis')
            ->assertJsonPath('data.contrato.estado', 'MT');
    }

    public function test_funil_4_parecer_route_requires_motivo_reprovacao_and_inactivates_pipeline_when_reprovado(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $motivoUuid = $this->createMotivoReprovacaoRow('SEM LIMITE DE CREDITO');
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $missingReason = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'REPROVADO',
            ]
        );

        $missingReason->assertStatus(422)
            ->assertJsonValidationErrors('motivo_reprovacao_uuid');

        $response = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'REPROVADO',
                'motivo_reprovacao_uuid' => $motivoUuid,
                'observacoes' => 'Reprovado por ausencia de garantias compativeis.',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('data.funil', 4)
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.parecer', 'REPROVADO')
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.motivo_alterar', null)
            ->assertJsonPath(
                'data.analise_credito.parecer_alta_direcao.observacoes',
                'Reprovado por ausencia de garantias compativeis.'
            )
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.motivo_reprovacao_uuid', $motivoUuid);

        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'funil' => 4,
            'ativo' => false,
        ]);

        $this->assertDatabaseCount('faturamento.parametros_fatura', 0);
    }

    public function test_funil_4_parecer_route_rejects_invalid_combinations_and_usage_outside_funil_4(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $motivoUuid = $this->createMotivoReprovacaoRow('PENDENCIA CADASTRAL');
        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $invalidCombination = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'ALTERAR',
                'motivo_alterar' => 'ALTERACAO_PRODUTO',
                'motivo_reprovacao_uuid' => $motivoUuid,
            ]
        );

        $invalidCombination->assertStatus(422)
            ->assertJsonValidationErrors('motivo_reprovacao_uuid');

        $invalidApproved = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'APROVADO',
                'motivo_alterar' => 'ALTERACAO_ANALISE',
            ]
        );

        $invalidApproved->assertStatus(422)
            ->assertJsonValidationErrors('motivo_alterar');

        $pipelineForaDoFunil = $this->createPipeline();

        $outsideResponse = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineForaDoFunil}/parecer-alta-direcao",
            [
                'parecer' => 'APROVADO',
            ]
        );

        $outsideResponse->assertStatus(422)
            ->assertJsonPath(
                'message',
                'O parecer da alta direcao so pode ser informado para pipeline ativa no funil 4.'
            );
    }

    public function test_funil_4_approved_parecer_effectivates_multiple_produtos_and_deactivates_previous_active_parametro(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $empresaUuid = $this->createEmpresa();
        $planoA = $this->createPlanoPagamentoRow('30/60', 2, 30);
        $planoB = $this->createPlanoPagamentoRow('30/60/90', 3, 30);
        $tipoA = $this->createTipoFaturamentoWithDias([2, 5]);
        $tipoB = $this->createTipoFaturamentoWithDias([3, 6]);
        $produtoA = $this->createProdutoServico($empresaUuid, 'CIOT');
        $produtoB = $this->createProdutoServico($empresaUuid, 'FRETE DIGITAL');

        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->attachProdutoToPipeline($pipelineUuid, $produtoA, $planoA, $tipoA, '4.50');
        $this->attachProdutoToPipeline($pipelineUuid, $produtoB, $planoB, $tipoB, '6.75');
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $pessoaUuid = DB::table('comercial.pipeline')->where('uuid', $pipelineUuid)->value('pessoa_uuid');
        $oldParametroUuid = $this->createParametroFaturaRow([
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoA,
            'tipo_faturamento_uuid' => $tipoB,
            'taxa' => '1.25',
            'ativo' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'APROVADO',
                'observacoes' => 'Aprovado com efetivacao de todos os produtos.',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('data.funil', 5)
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.parecer', 'APROVADO');

        $this->assertDatabaseHas('faturamento.parametros_fatura', [
            'uuid' => $oldParametroUuid,
            'ativo' => false,
        ]);

        $this->assertDatabaseHas('faturamento.parametros_fatura', [
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoA,
            'tipo_faturamento_uuid' => $tipoA,
            'taxa' => '4.50',
            'taxa_pagamento_agencia' => $this->defaultTaxaPagamentoAgencia(),
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('faturamento.parametros_fatura', [
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoB,
            'tipo_faturamento_uuid' => $tipoB,
            'taxa' => '6.75',
            'taxa_pagamento_agencia' => $this->defaultTaxaPagamentoAgencia(),
            'ativo' => true,
        ]);

        $this->assertSame(
            2,
            DB::table('faturamento.parametros_fatura')
                ->where('pessoa_uuid', $pessoaUuid)
                ->where('ativo', true)
                ->count()
        );
    }

    public function test_funil_4_approved_parecer_effectivates_produto_without_taxa_pagamento_agencia_for_posto_pipeline(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline([
            'transportadora' => false,
            'posto' => true,
        ]);
        $empresaUuid = $this->createEmpresa();
        $planoUuid = $this->createPlanoPagamentoRow('30/60', 2, 30);
        $tipoUuid = $this->createTipoFaturamentoWithDias([2, 5]);
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'ABASTECIMENTO');

        $this->advanceFunil($user, $pipelineUuid, 2);
        $pipelineProdutoUuid = $this->attachProdutoToPipeline($pipelineUuid, $produtoUuid, $planoUuid, $tipoUuid, '4.50');

        DB::table('comercial.pipeline_produto_detalhe')
            ->where('pipeline_produto_uuid', $pipelineProdutoUuid)
            ->update([
                'taxa_pagamento_agencia' => null,
                'updated_at' => now(),
            ]);

        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $pessoaUuid = DB::table('comercial.pipeline')->where('uuid', $pipelineUuid)->value('pessoa_uuid');

        $response = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'APROVADO',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('data.funil', 5)
            ->assertJsonPath('data.analise_credito.parecer_alta_direcao.parecer', 'APROVADO');

        $this->assertDatabaseHas('faturamento.parametros_fatura', [
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
            'tipo_faturamento_uuid' => $tipoUuid,
            'taxa' => '4.50',
            'taxa_pagamento_agencia' => null,
            'ativo' => true,
        ]);
    }

    public function test_funil_4_approved_parecer_returns_422_when_pipeline_has_no_produtos_para_efetivar(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $response = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'APROVADO',
            ]
        );

        $response->assertStatus(422)
            ->assertJsonPath(
                'message',
                'A aprovacao da analise exige ao menos um produto ativo com detalhe completo na proposta.'
            );

        $this->assertDatabaseCount('faturamento.parametros_fatura', 0);
        $this->assertDatabaseMissing('comercial.parecer_alta_direcao', [
            'parecer' => 'APROVADO',
        ]);
        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'funil' => 4,
        ]);
    }

    public function test_funil_4_approved_parecer_returns_422_when_active_produto_has_no_detalhe_completo(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $empresaUuid = $this->createEmpresa();
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'DOC FRETE');

        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->attachProdutoSemDetalheToPipeline($pipelineUuid, $produtoUuid);
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $response = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'APROVADO',
            ]
        );

        $response->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Todos os produtos ativos da proposta devem possuir tipo de faturamento com plano configurado em todos os dias e taxa. Para pipeline de transportadora, a taxa de pagamento da agencia tambem e obrigatoria para efetivacao.'
            );

        $this->assertDatabaseCount('faturamento.parametros_fatura', 0);
        $this->assertDatabaseMissing('comercial.parecer_alta_direcao', [
            'parecer' => 'APROVADO',
        ]);
    }

    public function test_funil_4_approved_parecer_returns_422_when_transportadora_produto_has_no_taxa_pagamento_agencia(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $empresaUuid = $this->createEmpresa();
        $planoUuid = $this->createPlanoPagamentoRow('30/60', 2, 30);
        $tipoUuid = $this->createTipoFaturamentoWithDias([2, 5]);
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'FRETE SEM TAXA AGENCIA');

        $this->advanceFunil($user, $pipelineUuid, 2);
        $pipelineProdutoUuid = $this->attachProdutoToPipeline($pipelineUuid, $produtoUuid, $planoUuid, $tipoUuid, '3.50');

        DB::table('comercial.pipeline_produto_detalhe')
            ->where('pipeline_produto_uuid', $pipelineProdutoUuid)
            ->update([
                'taxa_pagamento_agencia' => null,
                'updated_at' => now(),
            ]);

        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $response = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'APROVADO',
            ]
        );

        $response->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Todos os produtos ativos da proposta devem possuir tipo de faturamento com plano configurado em todos os dias e taxa. Para pipeline de transportadora, a taxa de pagamento da agencia tambem e obrigatoria para efetivacao.'
            );

        $this->assertDatabaseCount('faturamento.parametros_fatura', 0);
        $this->assertDatabaseMissing('comercial.parecer_alta_direcao', [
            'parecer' => 'APROVADO',
        ]);
    }

    public function test_funil_4_approved_parecer_returns_422_when_tipo_faturamento_has_day_without_plano(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $empresaUuid = $this->createEmpresa();
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'DOC LEGADO');
        $tipoUuid = $this->createTipoFaturamento();

        DB::table('comercial.tipo_faturamento_dias')->insert([
            'uuid' => (string) Str::uuid(),
            'tipo_faturamento_uuid' => $tipoUuid,
            'plano_pagamento_uuid' => null,
            'dias' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->attachProdutoToPipeline($pipelineUuid, $produtoUuid, $tipoUuid, '3.50');
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $response = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'APROVADO',
            ]
        );

        $response->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Todos os produtos ativos da proposta devem possuir tipo de faturamento com plano configurado em todos os dias e taxa. Para pipeline de transportadora, a taxa de pagamento da agencia tambem e obrigatoria para efetivacao.'
            );

        $this->assertDatabaseCount('faturamento.parametros_fatura', 0);
        $this->assertDatabaseMissing('comercial.parecer_alta_direcao', [
            'parecer' => 'APROVADO',
        ]);
    }

    public function test_funil_4_approved_parecer_rolls_back_parecer_and_funil_when_effectivacao_fails(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $empresaUuid = $this->createEmpresa();
        $planoUuid = $this->createPlanoPagamentoRow('PLANO ROLLBACK', 2, 30);
        $tipoUuid = $this->createTipoFaturamentoWithDias([2, 5]);
        $produtoUuid = $this->createProdutoServico($empresaUuid, 'PRODUTO ROLLBACK');

        $this->advanceFunil($user, $pipelineUuid, 2);
        $this->attachProdutoToPipeline($pipelineUuid, $produtoUuid, $planoUuid, $tipoUuid, '5.00');
        $this->advanceFunil($user, $pipelineUuid, 3);
        $this->advanceFunil($user, $pipelineUuid, 4);

        $this->app->instance(ParametroFaturaRepository::class, new class extends ParametroFaturaRepository
        {
            public function replaceActiveForPessoaProduto(array $data): ParametroFatura
            {
                throw new \RuntimeException('Falha simulada na efetivacao.');
            }
        });

        $response = $this->actingAs($user, 'sanctum')->putJson(
            "/api/comercial/pipelines/{$pipelineUuid}/parecer-alta-direcao",
            [
                'parecer' => 'APROVADO',
            ]
        );

        $response->assertStatus(500);

        $this->assertDatabaseCount('faturamento.parametros_fatura', 0);
        $this->assertDatabaseMissing('comercial.analise_credito', [
            'pipeline_uuid' => $pipelineUuid,
        ]);
        $this->assertDatabaseMissing('comercial.parecer_alta_direcao', [
            'parecer' => 'APROVADO',
        ]);
        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineUuid,
            'funil' => 4,
            'ativo' => true,
        ]);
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
            ->assertJsonPath('data.anexos.0.tipo', 'anexo')
            ->assertJsonPath('data.anexos.0.nome_original', 'comprovante.pdf')
            ->assertJsonPath('data.anexos.0.referencia_inline', null)
            ->assertJsonCount(1, 'data.anexos');

        $anotacaoUuid = $storeResponse->json('data.uuid');
        $anexoUuid = $storeResponse->json('data.anexos.0.uuid');
        $anexoPath = DB::table('comercial.anotacoes_anexo')
            ->where('uuid', $anexoUuid)
            ->value('pasta');

        Storage::disk((string) config('filesystems.default'))->assertExists($anexoPath);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}/anotacoes")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.anexos.0.tipo', 'anexo');

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}/anotacoes/{$anotacaoUuid}")
            ->assertOk()
            ->assertJsonPath('data.uuid', $anotacaoUuid)
            ->assertJsonPath('data.anexos.0.download_url', url("/api/comercial/pipelines/{$pipelineUuid}/anotacoes/{$anotacaoUuid}/anexos/{$anexoUuid}/download"));

        $download = $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/pipelines/{$pipelineUuid}/anotacoes/{$anotacaoUuid}/anexos/{$anexoUuid}/download");
        $download->assertOk();
        $this->assertStringContainsString('comprovante.pdf', (string) $download->headers->get('content-disposition'));
    }

    public function test_anotacao_preserves_html_content_exactly_as_sent(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $html = <<<'HTML'
<p><strong>Testando </strong>o <em>diário </em><u>comercial </u>2 para ver se esta : </p><ul><li><p>Salvando </p></li></ul><ol><li><p>Mostrando anotações </p></li></ol><h1>Imagens anexo </h1><h2>Imagens no corpo do texto</h2><img src="arquivo-ref:inline-1-inline_0_pikachu.png" alt="inline_0_pikachu.png"><p></p>
HTML;

        $storeResponse = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/anotacoes", [
            'nota' => $html,
        ]);

        $storeResponse->assertCreated()
            ->assertJsonPath('data.nota', $html);

        $anotacaoUuid = $storeResponse->json('data.uuid');

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}/anotacoes/{$anotacaoUuid}")
            ->assertOk()
            ->assertJsonPath('data.nota', $html);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}")
            ->assertOk()
            ->assertJsonPath('data.historico.0.conteudo', $html);
    }

    public function test_anotacao_accepts_inline_and_detached_files_and_returns_metadata(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();
        $this->advanceFunil($user, $pipelineUuid, 2);

        $html = <<<'HTML'
<p>Imagem inline</p><img src="arquivo-ref:inline-1-inline_0_pikachu.png" alt="inline_0_pikachu.png"><p>Fim</p>
HTML;

        $response = $this->actingAs($user, 'sanctum')->post("/api/comercial/pipelines/{$pipelineUuid}/anotacoes", [
            'nota' => $html,
            'inline' => [
                UploadedFile::fake()->image('inline_0_pikachu.png'),
            ],
            'anexos' => [
                UploadedFile::fake()->create('manual.pdf', 20, 'application/pdf'),
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nota', $html)
            ->assertJsonCount(2, 'data.anexos');

        $anotacaoUuid = $response->json('data.uuid');
        $anexos = collect($response->json('data.anexos'))->keyBy('tipo');

        $this->assertSame('inline_0_pikachu.png', $anexos['inline']['nome_original']);
        $this->assertSame('arquivo-ref:inline-1-inline_0_pikachu.png', $anexos['inline']['referencia_inline']);
        $this->assertSame('manual.pdf', $anexos['anexo']['nome_original']);
        $this->assertNull($anexos['anexo']['referencia_inline']);
        $this->assertStringContainsString(
            "/api/comercial/pipelines/{$pipelineUuid}/anotacoes/{$anotacaoUuid}/anexos/",
            $anexos['inline']['download_url']
        );

        $this->assertDatabaseHas('comercial.anotacoes_anexo', [
            'uuid' => $anexos['inline']['uuid'],
            'anotacoes_uuid' => $anotacaoUuid,
            'tipo' => 'inline',
            'referencia_inline' => 'arquivo-ref:inline-1-inline_0_pikachu.png',
            'nome_original' => 'inline_0_pikachu.png',
            'disk' => (string) config('filesystems.default'),
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}/anotacoes")
            ->assertOk()
            ->assertJsonPath('data.0.anexos.0.tipo', 'inline');

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}/anotacoes/{$anotacaoUuid}")
            ->assertOk()
            ->assertJsonPath('data.nota', $html)
            ->assertJsonCount(2, 'data.anexos');

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/pipelines/{$pipelineUuid}")
            ->assertOk()
            ->assertJsonPath('data.historico.0.conteudo', $html)
            ->assertJsonPath('data.historico.0.inline.0.name', 'inline-1-inline_0_pikachu.png')
            ->assertJsonPath('data.historico.0.inline.0.uuid', $anexos['inline']['uuid'])
            ->assertJsonPath('data.historico.0.anexo.0', $anexos['anexo']['uuid']);
    }

    public function test_anotacao_returns_422_when_inline_file_is_not_referenced_in_html(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $response = $this->withHeaders(['Accept' => 'application/json'])
            ->actingAs($user, 'sanctum')
            ->post("/api/comercial/pipelines/{$pipelineUuid}/anotacoes", [
                'nota' => '<p>Sem imagem inline referenciada</p>',
                'inline' => [
                    UploadedFile::fake()->image('foto.png'),
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('inline');
    }

    public function test_anotacao_returns_422_when_html_reference_has_no_matching_inline_file(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $response = $this->withHeaders(['Accept' => 'application/json'])
            ->actingAs($user, 'sanctum')
            ->post("/api/comercial/pipelines/{$pipelineUuid}/anotacoes", [
                'nota' => '<img src="arquivo-ref:inline-1-inline_0_pikachu.png" alt="inline_0_pikachu.png">',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('inline');
    }

    public function test_anotacao_returns_422_for_duplicate_inline_names(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $response = $this->withHeaders(['Accept' => 'application/json'])
            ->actingAs($user, 'sanctum')
            ->post("/api/comercial/pipelines/{$pipelineUuid}/anotacoes", [
                'nota' => '<img src="arquivo-ref:inline-1-foto.png" alt="foto.png">',
                'inline' => [
                    UploadedFile::fake()->image('foto.png'),
                    UploadedFile::fake()->image('foto.png'),
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('inline');
    }

    public function test_anotacao_returns_422_when_inline_and_detached_names_conflict(): void
    {
        $user = $this->createAuthenticatedUser();
        $pipelineUuid = $this->createPipeline();

        $response = $this->withHeaders(['Accept' => 'application/json'])
            ->actingAs($user, 'sanctum')
            ->post("/api/comercial/pipelines/{$pipelineUuid}/anotacoes", [
                'nota' => '<img src="arquivo-ref:inline-1-mesmo.png" alt="mesmo.png">',
                'inline' => [
                    UploadedFile::fake()->image('mesmo.png'),
                ],
                'anexos' => [
                    UploadedFile::fake()->create('mesmo.png', 10, 'image/png'),
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('anexos');
    }

    private function advanceFunil(User $user, string $pipelineUuid, int $funil): void
    {
        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/comercial/pipelines/{$pipelineUuid}/funil", ['funil' => $funil])
            ->assertOk();
    }

    private function createPipeline(array $pessoaOverrides = []): string
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoaElegivel($pessoaOverrides);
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

    private function createPessoaElegivel(array $overrides = []): string
    {
        return $this->createPessoaBase(true, $overrides);
    }

    private function createPessoaNaoElegivel(): string
    {
        return $this->createPessoaBase(false);
    }

    private function createPessoaCard(array $overrides = []): string
    {
        self::$sequence++;

        $uuid = (string) Str::uuid();
        $documento = str_pad((string) (21000000000000 + self::$sequence), 14, '0', STR_PAD_LEFT);
        $now = now();

        DB::table('crm.pessoa')->insert(array_merge([
            'uuid' => $uuid,
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => $documento,
            'pf_pj' => 'PJ',
            'nome' => 'PESSOA CARD ' . self::$sequence,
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
        ], $overrides));

        return $uuid;
    }

    private function createPessoaBase(bool $elegivel, array $overrides = []): string
    {
        self::$sequence++;

        $uuid = (string) Str::uuid();
        $documento = str_pad((string) (20000000000000 + self::$sequence), 14, '0', STR_PAD_LEFT);
        $now = now();

        DB::table('crm.pessoa')->insert(array_merge([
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
        ], $overrides));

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

    private function createCanalOrigem(?string $nome = null): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.canal_origem')->insert([
            'uuid' => $uuid,
            'nome' => $nome ?? ('CANAL ' . Str::upper(Str::random(5))),
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createPipelineRow(array $overrides = []): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.pipeline')->insert(array_merge([
            'uuid' => $uuid,
            'pessoa_uuid' => $this->createPessoaElegivel(),
            'canal_origem_uuid' => $this->createCanalOrigem(),
            'consultor_venda_uuid' => $this->createConsultorVenda(),
            'funil' => 1,
            'nome_contato' => 'CARD PIPELINE',
            'ativo' => true,
            'visualizada' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));

        return $uuid;
    }

    private function createPipelineContratoRow(string $pipelineUuid, array $overrides = []): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.pipeline_contrato')->insert(array_merge([
            'uuid' => $uuid,
            'pipeline_uuid' => $pipelineUuid,
            'envelope_id' => 'env-' . Str::lower(Str::random(10)),
            'status' => 'sent',
            'arquivo_path' => sprintf('comercial/pipeline-contrato/%s/contrato.pdf', $pipelineUuid),
            'assinado_em' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));

        return $uuid;
    }

    private function createContratoParticipante(
        string $pipelineUuid,
        string $tipo,
        string $nome,
        string $cpfCnpj,
        string $email,
        ?string $pessoaUuid = null
    ): string {
        $uuid = (string) Str::uuid();
        $now = now();
        $pessoaUuid ??= $this->createPessoaCard([
            'nome' => $nome,
            'cpf_cnpj' => $cpfCnpj,
            'pf_pj' => strlen($cpfCnpj) === 14 ? 'PJ' : 'PF',
            'fiador' => $tipo === 'FIADOR',
            'representante_legal' => $tipo === 'REPRESENTANTE_LEGAL',
        ]);

        DB::table('comercial.pipeline_contrato_participante')->insert([
            'uuid' => $uuid,
            'pipeline_uuid' => $pipelineUuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo' => $tipo,
            'nome' => $nome,
            'cpf_cnpj' => $cpfCnpj,
            'email' => $email,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createConsultorVenda(array $overrides = []): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.consultor_venda')->insert(array_merge([
            'uuid' => $uuid,
            'nome' => 'CONSULTOR ' . Str::upper(Str::random(5)),
            'ativo' => true,
            'telefone' => '65999990000',
            'email' => 'consultor.' . Str::lower(Str::random(5)) . '@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));

        return $uuid;
    }

    private function createResponsavelAltaDirecao(array $overrides = []): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.responsavel_alta_direcao')->insert(array_merge([
            'uuid' => $uuid,
            'nome' => 'RESPONSAVEL ' . Str::upper(Str::random(5)),
            'ativo' => true,
            'telefone' => '65999991111',
            'email' => 'responsavel.' . Str::lower(Str::random(5)) . '@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));

        return $uuid;
    }

    private function createPessoaTelefone(string $pessoaUuid, string $telefone, bool $principal = false): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.telefone')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo' => 'CELULAR',
            'telefone' => $telefone,
            'principal' => $principal,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createPessoaEmail(string $pessoaUuid, string $email, bool $principal = false): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.email')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo' => 'COMERCIAL',
            'email' => $email,
            'principal' => $principal,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createPessoaEndereco(
        string $pessoaUuid,
        string $cidadeNome,
        string $estadoUf,
        bool $principal = true,
        bool $ativo = true
    ): string {
        $estado = Estado::create([
            'uuid' => (string) Str::uuid(),
            'nome' => 'ESTADO ' . $estadoUf . ' ' . Str::upper(Str::random(4)),
            'uf' => $estadoUf,
            'ativo' => true,
        ]);

        $cidade = Cidade::create([
            'uuid' => (string) Str::uuid(),
            'nome' => $cidadeNome,
            'estado_id' => $estado->id,
            'ativo' => true,
        ]);

        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.endereco')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo' => 'COMERCIAL',
            'cep' => '78000-000',
            'cidade_uuid' => $cidade->uuid,
            'logradouro' => 'Rua Comercial',
            'numero' => '100',
            'complemento' => null,
            'bairro' => 'Centro',
            'principal' => $principal,
            'ativo' => $ativo,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createSocioPessoa(string $nome): string
    {
        self::$sequence++;

        $pessoaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => str_pad((string) (50000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'pf_pj' => 'PF',
            'nome' => $nome,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => true,
            'grupo_empresarial_uuid' => null,
            'classificacao_uuid' => null,
            'regiao_uuid' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.socio')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoaUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $pessoaUuid;
    }

    private function createQualificacaoSocio(string $nome): string
    {
        self::$sequence++;
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.qualificacao_socio')->insert([
            'uuid' => $uuid,
            'codigo' => sprintf('Q%04d', self::$sequence),
            'nome' => $nome,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createSocioVinculo(
        string $pessoaJuridicaUuid,
        string $socioPessoaUuid,
        float $cota,
        ?string $qualificacaoSocioUuid = null
    ): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.socio_vinculo')->insert([
            'uuid' => $uuid,
            'pessoa_juridica_uuid' => $pessoaJuridicaUuid,
            'pessoa_socio_uuid' => $socioPessoaUuid,
            'qualificacao_socio_uuid' => $qualificacaoSocioUuid,
            'cota' => $cota,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createSocioDocumento(string $socioPessoaUuid, string $tipo, string $usuarioUuid): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.socio_documento')->insert([
            'uuid' => $uuid,
            'socio_pessoa_uuid' => $socioPessoaUuid,
            'tipo' => $tipo,
            'usuario_uuid' => $usuarioUuid,
            'pasta' => sprintf('comercial/socio-documento/%s/%s.pdf', $socioPessoaUuid, $tipo),
            'nome_original' => $tipo . '.pdf',
            'disk' => (string) config('filesystems.default'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function fakePdfGenerator(): PdfGenerator
    {
        return new class extends PdfGenerator
        {
            public array $receivedHtml = [];

            public function generate(string $html): string
            {
                $this->receivedHtml[] = $html;

                return 'PDF_SIMULADO::' . $html;
            }
        };
    }

    private function fakePdfPageAppender(): PdfPageAppender
    {
        return new class extends PdfPageAppender
        {
            public array $calls = [];

            public function appendPage(string $basePdfPath, string $pagePdfBinary): string
            {
                $this->calls[] = [
                    'base_pdf_path' => $basePdfPath,
                    'page_pdf_binary' => $pagePdfBinary,
                ];

                return 'PDF_COMPOSTO::' . basename($basePdfPath) . '::' . $pagePdfBinary;
            }
        };
    }

    private function createProdutoServico(string $empresaUuid, string $nome): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function attachProdutoToPipeline(
        string $pipelineUuid,
        string $produtoServicoUuid,
        string $legacyPlanoOuTipoFaturamentoUuid,
        string $tipoFaturamentoUuidOuTaxa,
        ?string $taxa = null,
        ?array $financialConfig = null,
        ?string $taxaPagamentoAgencia = null
    ): string {
        $tipoFaturamentoUuid = $taxa === null
            ? $legacyPlanoOuTipoFaturamentoUuid
            : $tipoFaturamentoUuidOuTaxa;
        $taxa = $taxa ?? $tipoFaturamentoUuidOuTaxa;
        $produtoUuid = (string) Str::uuid();
        $detalheUuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.pipeline_produto')->insert([
            'uuid' => $produtoUuid,
            'pipeline_uuid' => $pipelineUuid,
            'produto_servicos_uuid' => $produtoServicoUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('comercial.pipeline_produto_detalhe')->insert([
            'uuid' => $detalheUuid,
            'pipeline_produto_uuid' => $produtoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => $taxa,
            'taxa_pagamento_agencia' => $taxaPagamentoAgencia ?? $this->defaultTaxaPagamentoAgencia(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $produtoUuid;
    }

    private function attachProdutoSemDetalheToPipeline(
        string $pipelineUuid,
        string $produtoServicoUuid
    ): string {
        $produtoUuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.pipeline_produto')->insert([
            'uuid' => $produtoUuid,
            'pipeline_uuid' => $pipelineUuid,
            'produto_servicos_uuid' => $produtoServicoUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $produtoUuid;
    }

    private function createPipelineLog(
        string $pipelineUuid,
        ?string $usuarioUuid,
        string $entidade,
        ?string $entidadeUuid,
        $createdAt
    ): string {
        $uuid = (string) Str::uuid();

        DB::table('comercial.pipeline_log')->insert([
            'uuid' => $uuid,
            'pipeline_uuid' => $pipelineUuid,
            'usuario_uuid' => $usuarioUuid,
            'acao' => 'update',
            'entidade' => $entidade,
            'entidade_uuid' => $entidadeUuid,
            'antes' => null,
            'depois' => null,
            'created_at' => $createdAt,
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

    private function createPlanoPagamentoRow(string $nome, int $parcelaQuantidade, int $parcelaPrazo): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.plano_pagamento')->insert([
            'uuid' => $uuid,
            'ativo' => true,
            'nome' => $nome,
            'parcela_quantidade' => $parcelaQuantidade,
            'parcela_prazo' => $parcelaPrazo,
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
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createTipoFaturamentoWithDias(array $dias, string $origem = 'EMISSAO'): string
    {
        $uuid = (string) Str::uuid();
        $now = now();
        $defaultPlanoUuid = $this->createPlanoPagamento();

        DB::table('comercial.tipo_faturamento')->insert([
            'uuid' => $uuid,
            'ativo' => true,
            'nome' => 'TIPO ' . Str::upper(Str::random(5)),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($dias as $dia) {
            $diaPayload = is_array($dia) ? $dia : ['dia' => $dia];

            DB::table('comercial.tipo_faturamento_dias')->insert([
                'uuid' => (string) Str::uuid(),
                'tipo_faturamento_uuid' => $uuid,
                'plano_pagamento_uuid' => $diaPayload['plano_pagamento_uuid'] ?? $defaultPlanoUuid,
                'dias' => $diaPayload['dia'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $uuid;
    }

    private function createTipoFaturamentoRow(string $nome, array $dias, string $origem = 'EMISSAO'): string
    {
        $uuid = (string) Str::uuid();
        $now = now();
        $defaultPlanoUuid = $this->createPlanoPagamento();

        DB::table('comercial.tipo_faturamento')->insert([
            'uuid' => $uuid,
            'ativo' => true,
            'nome' => $nome,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($dias as $dia) {
            $diaPayload = is_array($dia) ? $dia : ['dia' => $dia];

            DB::table('comercial.tipo_faturamento_dias')->insert([
                'uuid' => (string) Str::uuid(),
                'tipo_faturamento_uuid' => $uuid,
                'plano_pagamento_uuid' => $diaPayload['plano_pagamento_uuid'] ?? $defaultPlanoUuid,
                'dias' => $diaPayload['dia'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $uuid;
    }

    private function createParecerForPipeline(
        string $pipelineUuid,
        string $parecer,
        ?string $motivoAlterar = null,
        ?string $motivoReprovacaoUuid = null,
        ?string $observacoes = null
    ): string
    {
        $analiseUuid = (string) Str::uuid();
        $parecerUuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.analise_credito')->insert([
            'uuid' => $analiseUuid,
            'pipeline_uuid' => $pipelineUuid,
            'analise_financeira' => null,
            'parecer_juridico' => null,
            'analise_risco' => null,
            'analise_contabil' => null,
            'observacoes_finais' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('comercial.parecer_alta_direcao')->insert([
            'uuid' => $parecerUuid,
            'analise_credito_uuid' => $analiseUuid,
            'parecer' => $parecer,
            'motivo_alterar' => $motivoAlterar,
            'observacoes' => $observacoes,
            'motivo_reprovacao_uuid' => $motivoReprovacaoUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $parecerUuid;
    }

    private function createParametroFaturaRow(array $overrides = []): string
    {
        $uuid = (string) Str::uuid();
        $financialConfig = $this->defaultFinancialConfig();
        unset($overrides['plano_pagamento_uuid']);

        DB::table('faturamento.parametros_fatura')->insert(array_merge([
            'uuid' => $uuid,
            'pessoa_uuid' => $this->createPessoaElegivel(),
            'produto_servicos_uuid' => $this->createProdutoServico(
                $this->createEmpresa(),
                'PARAMETRO ' . Str::upper(Str::random(5))
            ),
            'tipo_faturamento_uuid' => $this->createTipoFaturamento(),
            'taxa' => '1.50',
            'taxa_pagamento_agencia' => $this->defaultTaxaPagamentoAgencia(),
            'historico_uuid_lancamento' => $financialConfig['historico_uuid_lancamento'],
            'categoria_financeira_uuid_lancamento' => $financialConfig['categoria_financeira_uuid_lancamento'],
            'centro_custo_uuid_lancamento' => $financialConfig['centro_custo_uuid_lancamento'],
            'conta_fluxo_uuid_lancamento' => $financialConfig['conta_fluxo_uuid_lancamento'],
            'historico_uuid_consumo' => $financialConfig['historico_uuid_consumo'],
            'categoria_financeira_uuid_consumo' => $financialConfig['categoria_financeira_uuid_consumo'],
            'centro_custo_uuid_consumo' => $financialConfig['centro_custo_uuid_consumo'],
            'conta_fluxo_uuid_consumo' => $financialConfig['conta_fluxo_uuid_consumo'],
            'ativo' => true,
        ], $overrides));

        return $uuid;
    }

    private function defaultTaxaPagamentoAgencia(): string
    {
        return '1.75';
    }

    /**
     * @return array<string, string>
     */
    private function defaultFinancialConfig(): array
    {
        return array_merge(
            $this->createFinancialSideConfig('lancamento', HistoricoTipo::ENTRADA),
            $this->createFinancialSideConfig('consumo', HistoricoTipo::SAIDA)
        );
    }

    /**
     * @return array<string, string>
     */
    private function createFinancialSideConfig(string $suffix, HistoricoTipo $tipo): array
    {
        $historicoUuid = $this->createHistoricoFinanceiro($suffix, $tipo);

        return [
            "historico_uuid_{$suffix}" => $historicoUuid,
            "categoria_financeira_uuid_{$suffix}" => $this->createCategoriaFinanceira($historicoUuid, $suffix, $tipo),
            "centro_custo_uuid_{$suffix}" => $this->createCentroCusto($suffix),
            "conta_fluxo_uuid_{$suffix}" => $this->createContaFluxo($suffix),
        ];
    }

    private function createHistoricoFinanceiro(string $label, HistoricoTipo $tipo): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('controladoria.historico')->insert([
            'uuid' => $uuid,
            'tipo' => $tipo->value,
            'descricao' => 'HISTORICO '.Str::upper($label).' '.Str::upper(Str::random(4)),
            'conta_debito_id' => null,
            'conta_credito_id' => null,
            'created_by' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        return $uuid;
    }

    private function createCategoriaFinanceira(string $historicoUuid, string $label, HistoricoTipo $tipo): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('controladoria.financeiro_categoria')->insert([
            'uuid' => $uuid,
            'historico_uuid' => $historicoUuid,
            'descricao' => 'CATEGORIA '.Str::upper($label).' '.Str::upper(Str::random(4)),
            'tipo' => $tipo->value,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        return $uuid;
    }

    private function createCentroCusto(string $label): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('controladoria.centro_de_custo')->insert([
            'uuid' => $uuid,
            'descricao' => 'CENTRO '.Str::upper($label).' '.Str::upper(Str::random(4)),
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        return $uuid;
    }

    private function createContaFluxo(string $label): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('controladoria.plano_de_contas')->insert([
            'uuid' => $uuid,
            'natureza_da_conta' => 1,
            'indice' => '2.'.str_pad((string) (++self::$sequence), 3, '0', STR_PAD_LEFT),
            'descricao' => 'CONTA '.Str::upper($label).' '.Str::upper(Str::random(4)),
            'conta_sintetica' => false,
            'conta_fluxo' => true,
            'conta_bancaria' => false,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        return $uuid;
    }

    private function createMotivoReprovacaoRow(string $nome, bool $ativo = true): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.motivo_reprovacao')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'ativo' => $ativo,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createPipelineDocumentoTipoRow(
        string $nome,
        bool $somenteTransportadora = false,
        int $ordem = 1,
        bool $ativo = true
    ): string {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.pipeline_documento_tipo')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'somente_transportadora' => $somenteTransportadora,
            'ordem' => $ordem,
            'ativo' => $ativo,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createPipelineDocumentoRow(
        string $pipelineUuid,
        string $tipoUuid,
        ?string $usuarioUuid = null,
        string $nomeOriginal = 'arquivo.pdf'
    ): string {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.pipeline_documento')->insert([
            'uuid' => $uuid,
            'pipeline_uuid' => $pipelineUuid,
            'pipeline_documento_tipo_uuid' => $tipoUuid,
            'usuario_uuid' => $usuarioUuid,
            'pasta' => 'comercial/pipeline-documento/' . $pipelineUuid . '/' . $nomeOriginal,
            'nome_original' => $nomeOriginal,
            'disk' => (string) config('filesystems.default'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }
}
