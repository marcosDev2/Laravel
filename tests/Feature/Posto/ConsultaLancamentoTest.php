<?php

namespace Tests\Feature\Posto;

use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConsultaLancamentoTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUTO_FRETE_UUID = '44dbc15c-819a-4427-ac7c-c90fb652119e';

    private const PRODUTO_FRETE_UUID_ALTERNATIVO = '7d6df1c0-8d4e-4ef5-83b9-3d6b1e0f5c11';

    private const PRODUTO_CIOT_UUID = '88fbf1dd-0507-4780-8432-f6259d37f4c4';

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_index_lists_grouped_lancamentos_with_filters(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('AUTO POSTO TESTE');
        $outroPosto = $this->createPosto('OUTRO POSTO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TESTE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $this->createProduto(self::PRODUTO_FRETE_UUID, 'FRETE', 'FRETE', $posto['pessoa_uuid']);

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12345',
            status: 'A',
            valor: '1234.56',
            faturadoTransportadora: true,
            createdAt: now()->subMinute(),
        );

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12399',
            status: 'L',
            valor: '456.78',
            faturadoTransportadora: false,
            createdAt: now(),
        );

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12301',
            status: 'C',
            valor: '111.11',
            faturadoTransportadora: false,
            createdAt: now()->subMinutes(2),
        );

        $this->createLancamentoItem(
            empresaUuid: $outroPosto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $outroPosto['cpf_cnpj'],
            numeroDoc: '99999',
            status: 'A',
            valor: '999.99',
            faturadoTransportadora: true,
            createdAt: now(),
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson(
            '/api/posto/consulta-lancamento?numero_doc=123&status=A,L,C&produto=FRETE&page=1&per_page=10'
        );

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    [
                        'id_posto',
                        'razao_social_posto',
                        'cpf_cnpj_posto',
                        'transportadoras' => [
                            [
                                'cpf_cnpj_transportadora',
                                'id_transportadora',
                                'razao_social_transportadora',
                                'docs' => [
                                    [
                                        'codigo',
                                        'uuid',
                                        'lancamento_uuid',
                                        'lancamento_item_uuid',
                                        'status',
                                        'produto',
                                        'produto_codigo',
                                        'valor_pag',
                                        'numero_doc',
                                        'data_lancamento',
                                        'nome_tipo_documento',
                                        'cpf_beneficiado',
                                        'nome_beneficiado',
                                        'nome_proprietario',
                                        'cpf_cnpj_proprietario',
                                        'placa',
                                        'fat_posto',
                                        'fat_transp',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                'meta',
                'links',
            ])
            ->assertJsonPath('data.0.razao_social_posto', 'AUTO POSTO TESTE')
            ->assertJsonPath('data.0.transportadoras.0.razao_social_transportadora', 'TRANSPORTADORA TESTE')
            ->assertJsonPath('data.0.transportadoras.0.cpf_cnpj_transportadora', $transportadora['cpf_cnpj'])
            ->assertJsonCount(3, 'data.0.transportadoras.0.docs')
            ->assertJsonPath(
                'data.0.transportadoras.0.docs.0.lancamento_uuid',
                DB::table('lancamento.lancamento as l')
                    ->where('l.numero_doc', '12399')
                    ->value('l.uuid')
            )
            ->assertJsonPath(
                'data.0.transportadoras.0.docs.0.uuid',
                DB::table('lancamento.lancamento_item as li')
                    ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
                    ->where('l.numero_doc', '12399')
                    ->value('li.uuid')
            )
            ->assertJsonPath(
                'data.0.transportadoras.0.docs.0.lancamento_item_uuid',
                DB::table('lancamento.lancamento_item as li')
                    ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
                    ->where('l.numero_doc', '12399')
                    ->value('li.uuid')
            )
            ->assertJsonPath('data.0.transportadoras.0.docs.0.produto_codigo', 'FRETE')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.numero_doc', '12399')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.data_lancamento', '2026-04-08 10:30:40')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.fat_transp', false)
            ->assertJsonPath('data.0.transportadoras.0.docs.1.numero_doc', '12345')
            ->assertJsonPath('data.0.transportadoras.0.docs.1.data_lancamento', '2026-04-08 10:29:40')
            ->assertJsonPath('data.0.transportadoras.0.docs.1.fat_transp', true);
    }

    public function test_resumo_returns_only_dashboard_totals(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('AUTO POSTO TESTE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TESTE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $this->createProduto(self::PRODUTO_FRETE_UUID, 'FRETE', 'FRETE', $posto['pessoa_uuid']);
        $this->createProduto(self::PRODUTO_FRETE_UUID_ALTERNATIVO, 'OUTRO_PRODUTO', 'OUTRO PRODUTO', $posto['pessoa_uuid']);

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12345',
            status: 'A',
            valor: '1234.56',
            faturadoTransportadora: true,
            createdAt: now()->subMinute(),
        );

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12399',
            status: 'L',
            valor: '456.78',
            faturadoTransportadora: false,
            createdAt: now(),
        );

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12301',
            status: 'C',
            valor: '111.11',
            faturadoTransportadora: false,
            createdAt: now()->subMinutes(2),
            produtoUuid: self::PRODUTO_FRETE_UUID_ALTERNATIVO,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento/resumo?numero_doc=123&status=A,L,C');

        $response->assertOk()
            ->assertJsonStructure([
                'total_documentos',
                'total_valor_lancado',
                'produtos' => [
                    [
                        'produto_uuid',
                        'codigo',
                        'nome',
                        'quantidade_documentos',
                        'total_valor',
                    ],
                ],
                'situacoes' => [
                    'lancado',
                    'aprovado',
                    'reprovado',
                    'cancelado',
                    'digitalizacao',
                    'bloqueado',
                ],
            ])
            ->assertJsonPath('total_documentos', 3)
            ->assertJsonPath('total_valor_lancado', '1802.45')
            ->assertJsonCount(2, 'produtos')
            ->assertJsonPath('produtos.0.codigo', 'FRETE')
            ->assertJsonPath('produtos.0.quantidade_documentos', 2)
            ->assertJsonPath('produtos.0.total_valor', '1691.34')
            ->assertJsonPath('produtos.1.codigo', 'OUTRO_PRODUTO')
            ->assertJsonPath('produtos.1.quantidade_documentos', 1)
            ->assertJsonPath('produtos.1.total_valor', '111.11')
            ->assertJsonPath('situacoes.aprovado.total_documentos', 1)
            ->assertJsonPath('situacoes.aprovado.total_valor', '1234.56')
            ->assertJsonPath('situacoes.lancado.total_documentos', 1)
            ->assertJsonPath('situacoes.lancado.total_valor', '456.78')
            ->assertJsonPath('situacoes.cancelado.total_documentos', 1)
            ->assertJsonPath('situacoes.cancelado.total_valor', '111.11');
    }

    public function test_index_lists_consumed_ciot_as_itemized_rows(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO Lyzi');
        $transportadora = $this->createTransportadora('TRANSPORTADORA CIOT');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
            consumido: true,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $query = http_build_query([
            'cpf_cnpj_motorista' => '07446758120',
            'cpf_cnpj_transportadora' => $transportadora['cpf_cnpj'],
            'numero_documento' => 'DOC-98765',
            'placa' => 'BRA2E19',
            'produto' => 'CIOT,FRETE_DIGITAL',
        ]);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento?'.$query);

        $saldoItemUuid = (string) DB::table('lancamento.lancamento_item')
            ->where('lancamento_uuid', '98765000-0000-4000-8000-000000000001')
            ->where('tipo_documento_uuid', $tipoSaldoUuid)
            ->value('uuid');

        $adiantamentoItemUuid = (string) DB::table('lancamento.lancamento_item')
            ->where('lancamento_uuid', '98765000-0000-4000-8000-000000000001')
            ->where('tipo_documento_uuid', $tipoAdiantamentoUuid)
            ->value('uuid');

        $response->assertOk()
            ->assertJsonCount(2, 'data.0.transportadoras.0.docs')
            ->assertJsonFragment([
                'uuid' => $saldoItemUuid,
                'uuid_tipo' => 'item',
                'lancamento_uuid' => '98765000-0000-4000-8000-000000000001',
                'lancamento_item_uuid' => $saldoItemUuid,
                'produto_codigo' => 'CIOT',
                'tipo_documento' => 'SALDO',
                'valor_pag' => '1500.00',
                'valor_total' => 2000,
                'parcelas_count' => 2,
                'tem_saldo' => true,
            ])
            ->assertJsonFragment([
                'uuid' => $adiantamentoItemUuid,
                'uuid_tipo' => 'item',
                'lancamento_uuid' => '98765000-0000-4000-8000-000000000001',
                'lancamento_item_uuid' => $adiantamentoItemUuid,
                'produto_codigo' => 'CIOT',
                'tipo_documento' => 'ADIANTAMENTO',
                'valor_pag' => '500.00',
                'valor_total' => 2000,
                'parcelas_count' => 2,
                'tem_saldo' => true,
            ]);
    }

    public function test_index_lists_consumed_ciot_for_posto_that_consumed_even_when_other_company_launched(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO Lyzi');
        $transportadora = $this->createTransportadora('TRANSPORTADORA CIOT');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $transportadoraEmpresaUuid = (string) Str::uuid();

        Empresa::create([
            'uuid' => $transportadoraEmpresaUuid,
            'pessoa_uuid' => $transportadora['pessoa_uuid'],
            'ativo' => true,
        ]);

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $transportadoraEmpresaUuid,
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
            consumido: true,
        );

        DB::table('lancamento.operacoes')
            ->whereIn('lancamento_item_uuid', DB::table('lancamento.lancamento_item')
                ->where('lancamento_uuid', '98765000-0000-4000-8000-000000000001')
                ->select('uuid'))
            ->update([
                'beneficiario_uuid' => $posto['pessoa_uuid'],
                'updated_at' => now(),
            ]);

        DB::table('lancamento.documento_digital_consumo_tokens')->insert([
            'uuid' => (string) Str::uuid(),
            'lancamento_uuid' => '98765000-0000-4000-8000-000000000001',
            'posto_pessoa_uuid' => $posto['pessoa_uuid'],
            'usuario_uuid' => $user->uuid,
            'produto_codigo' => 'CIOT',
            'telefone' => '67999999999',
            'token_hash' => hash('sha256', '123456'),
            'attempts' => 0,
            'max_attempts' => 5,
            'expires_at' => now()->addMinutes(10),
            'validated_at' => now(),
            'consumed_at' => now(),
            'consumed_by_uuid' => $user->uuid,
            'invalidated_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $query = http_build_query([
            'cpf_cnpj_motorista' => '07446758120',
            'cpf_cnpj_transportadora' => $transportadora['cpf_cnpj'],
            'numero_documento' => 'DOC-98765',
            'placa' => 'BRA2E19',
            'produto' => 'CIOT',
        ]);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento?'.$query);

        $response->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.razao_social_posto', 'POSTO LYZI');
    }

    public function test_resumo_counts_consumed_ciot_as_items(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO Lyzi');
        $transportadora = $this->createTransportadora('TRANSPORTADORA CIOT');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
            consumido: true,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento/resumo?produto=CIOT');

        $response->assertOk()
            ->assertJsonPath('total_documentos', 2)
            ->assertJsonPath('total_valor_lancado', '2000.00')
            ->assertJsonPath('produtos.0.codigo', 'CIOT')
            ->assertJsonPath('produtos.0.quantidade_documentos', 2)
            ->assertJsonPath('produtos.0.total_valor', '2000.00')
            ->assertJsonPath('situacoes.lancado.total_documentos', 2)
            ->assertJsonPath('situacoes.lancado.total_valor', '2000.00');
    }

    public function test_documentos_digitais_lists_ciot_documents_flat(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO Lyzi');
        $transportadora = $this->createTransportadora('TRANSPORTADORA CIOT');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $query = http_build_query([
            'numero_documento' => 'DOC-98765',
            'cpf_cnpj_motorista' => '07446758120',
            'placa' => 'BRA2E19',
            'produto' => 'CIOT',
        ]);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/documentos-digitais?'.$query);

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', '98765000-0000-4000-8000-000000000001')
            ->assertJsonPath('data.0.lancamento_uuid', '98765000-0000-4000-8000-000000000001')
            ->assertJsonPath('data.0.lancamento_item_uuid', null)
            ->assertJsonPath('data.0.codigo', 'COD-1002')
            ->assertJsonPath('data.0.numero_documento', 'DOC-98765')
            ->assertJsonPath('data.0.produto_codigo', 'CIOT')
            ->assertJsonPath('data.0.valor_total', 2000)
            ->assertJsonPath('data.0.parcelas_count', 2)
            ->assertJsonPath('data.0.tem_saldo', true)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_index_does_not_list_ciot_without_consumo(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO Lyzi');
        $transportadora = $this->createTransportadora('TRANSPORTADORA CIOT');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
            consumido: false,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento?produto=CIOT');

        $response->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_index_lists_frete_digital_only_when_consumido(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO FRETE DIGITAL');
        $transportadora = $this->createTransportadora('TRANSPORTADORA FRETE DIGITAL');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $this->createProduto(self::PRODUTO_FRETE_UUID, 'FRETE_DIGITAL', 'FRETE DIGITAL', $posto['pessoa_uuid']);

        $itemConsumidoUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'FD-100',
            status: 'L',
            valor: '100.00',
            faturadoTransportadora: false,
            createdAt: now()->subMinute(),
            produtoUuid: self::PRODUTO_FRETE_UUID,
        );

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'FD-200',
            status: 'D',
            valor: '200.00',
            faturadoTransportadora: false,
            createdAt: now(),
            produtoUuid: self::PRODUTO_FRETE_UUID,
        );

        DB::table('lancamento.operacoes')->insert([
            'uuid' => (string) Str::uuid(),
            'valor_utilizado' => '100.00',
            'valor_taxa_beneficiario' => '0',
            'data_utilizacao' => now()->toDateString(),
            'faturado' => false,
            'beneficiario_uuid' => $transportadora['pessoa_uuid'],
            'fatura_uuid' => null,
            'lancamento_item_uuid' => $itemConsumidoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento?produto=FRETE_DIGITAL');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(1, 'data.0.transportadoras.0.docs')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.numero_doc', 'FD-100')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.produto_codigo', 'FRETE_DIGITAL');
    }

    public function test_documentos_digitais_lists_ciot_parcelas(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO Lyzi');
        $transportadora = $this->createTransportadora('TRANSPORTADORA CIOT');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/parcelas');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.lancamento_uuid', '98765000-0000-4000-8000-000000000001')
            ->assertJsonPath('data.0.tipo_documento_sigla', 'AD')
            ->assertJsonPath('data.0.tipo_documento', 'ADIANTAMENTO')
            ->assertJsonPath('data.0.valor', 500)
            ->assertJsonPath('data.0.valor_pago', 0)
            ->assertJsonPath('data.0.valor_disponivel', 500)
            ->assertJsonPath('data.0.produto_codigo', 'CIOT')
            ->assertJsonPath('data.1.tipo_documento_sigla', 'SD')
            ->assertJsonPath('data.1.tipo_documento', 'SALDO')
            ->assertJsonPath('data.1.valor', 1500)
            ->assertJsonPath('data.1.valor_disponivel', 1500);
    }

    public function test_consulta_parcelas_beneficiado_returns_first_matching_attempt_grouped_by_document(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO BENEFICIADO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA BENEFICIADO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
            status: 'D',
            numeroDocumento: '23432',
            placa: '23432',
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/documentos-digitais/consulta-parcelas-beneficiado?cpf_cnpj_transportadora='.$transportadora['cpf_cnpj'].'&cnpj_cpf_beneficiado=07446758120&cte=23432&placa_caminhao=23432');

        $response->assertOk()
            ->assertJsonPath('data.cnpj_cpf_beneficiado', '07446758120')
            ->assertJsonPath('data.nome_beneficiado', 'Motorista Lyzi')
            ->assertJsonPath('data.lancar_carta', false)
            ->assertJsonCount(1, 'data.documentos')
            ->assertJsonPath('data.documentos.0.nome_beneficiado', 'Motorista Lyzi')
            ->assertJsonPath('data.documentos.0.cnpj_cpf_beneficiado', '07446758120')
            ->assertJsonPath('data.documentos.0.cnpj_transportadora', $transportadora['cpf_cnpj'])
            ->assertJsonPath('data.documentos.0.cte', '23432')
            ->assertJsonPath('data.documentos.0.placa_caminhao', '23432')
            ->assertJsonPath('data.documentos.0.nome_produto', 'CIOT')
            ->assertJsonCount(2, 'data.documentos.0.parcelas')
            ->assertJsonPath('data.documentos.0.parcelas.0.situacao', 'D')
            ->assertJsonPath('data.documentos.0.parcelas.0.sigla_tipo_doc', 'AD')
            ->assertJsonPath('data.documentos.0.parcelas.0.valor', '500.00')
            ->assertJsonPath('data.documentos.0.parcelas.1.sigla_tipo_doc', 'SD')
            ->assertJsonPath('data.documentos.0.parcelas.1.valor', '1500.00');
    }

    public function test_consulta_parcelas_beneficiado_ignores_ciot_parcela_totalmente_consumida(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO BENEFICIADO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA BENEFICIADO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
            status: 'D',
            numeroDocumento: 'DOC-98765',
            placa: 'BRA2E20',
        );

        $adiantamentoItemUuid = (string) DB::table('lancamento.lancamento_item')
            ->where('lancamento_uuid', '98765000-0000-4000-8000-000000000001')
            ->where('tipo_documento_uuid', $tipoAdiantamentoUuid)
            ->value('uuid');

        DB::table('lancamento.operacoes')->insert([
            'uuid' => (string) Str::uuid(),
            'valor_utilizado' => '500.00',
            'valor_taxa_beneficiario' => '0',
            'data_utilizacao' => now()->toDateString(),
            'faturado' => false,
            'beneficiario_uuid' => $transportadora['pessoa_uuid'],
            'fatura_uuid' => null,
            'lancamento_item_uuid' => $adiantamentoItemUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/documentos-digitais/consulta-parcelas-beneficiado?cpf_cnpj_transportadora='.$transportadora['cpf_cnpj'].'&cnpj_cpf_beneficiado=07446758120&cte=DOC-98765&placa_caminhao=BRA2E20');

        $response->assertOk()
            ->assertJsonCount(1, 'data.documentos')
            ->assertJsonCount(1, 'data.documentos.0.parcelas')
            ->assertJsonPath('data.documentos.0.parcelas.0.sigla_tipo_doc', 'SD')
            ->assertJsonPath('data.documentos.0.parcelas.0.valor', '1500.00');
    }

    public function test_consulta_parcelas_beneficiado_returns_result_for_other_posto_context(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $postoOrigem = $this->createPosto('POSTO ORIGEM');
        $postoConsulta = $this->createPosto('POSTO CONSULTA');
        $transportadora = $this->createTransportadora('TRANSPORTADORA BENEFICIADO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $postoOrigem['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $postoOrigem['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
            status: 'D',
            numeroDocumento: 'DOC-98765',
            placa: 'BRA2E20',
        );

        $this->createAuthContextForPosto($user->uuid, $postoConsulta['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $postoConsulta['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/documentos-digitais/consulta-parcelas-beneficiado?cpf_cnpj_transportadora='.$transportadora['cpf_cnpj'].'&cnpj_cpf_beneficiado=07446758120&cte=DOC-98765&placa_caminhao=BRA2E20');

        $response->assertOk()
            ->assertJsonCount(1, 'data.documentos')
            ->assertJsonPath('data.documentos.0.numero_doc', 'DOC-98765')
            ->assertJsonPath('data.documentos.0.cnpj_transportadora', $transportadora['cpf_cnpj']);
    }

    public function test_consulta_parcelas_beneficiado_falls_back_to_beneficiado_attempt(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO BENEFICIADO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA BENEFICIADO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
            status: 'P',
            numeroDocumento: 'DOC-OUTRO',
            placa: 'XYZ1A23',
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/documentos-digitais/consulta-parcelas-beneficiado?cpf_cnpj_transportadora=99999999999&cnpj_cpf_beneficiado=07446758120&cte=23432&placa_caminhao=SEMPLACA');

        $response->assertOk()
            ->assertJsonPath('data.lancar_carta', true)
            ->assertJsonCount(1, 'data.documentos')
            ->assertJsonPath('data.documentos.0.numero_doc', 'DOC-OUTRO')
            ->assertJsonPath('data.documentos.0.parcelas.0.situacao', 'P');
    }

    public function test_consulta_parcelas_beneficiado_uses_root_beneficiado_when_attempt_does_not_include_it(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO BENEFICIADO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA BENEFICIADO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
            status: 'B',
            numeroDocumento: '99887',
            placa: 'AAA1B23',
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/documentos-digitais/consulta-parcelas-beneficiado?cpf_cnpj_transportadora='.$transportadora['cpf_cnpj'].'&cte=99887&placa_caminhao=AAA1B23');

        $response->assertOk()
            ->assertJsonPath('data.cnpj_cpf_beneficiado', '07446758120')
            ->assertJsonPath('data.nome_beneficiado', 'Motorista Lyzi')
            ->assertJsonPath('data.lancar_carta', false)
            ->assertJsonMissingPath('data.documentos.0.nome_beneficiado')
            ->assertJsonMissingPath('data.documentos.0.cnpj_cpf_beneficiado');
    }

    public function test_consulta_parcelas_beneficiado_returns_422_when_no_valid_attempt_exists(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO BENEFICIADO');

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/documentos-digitais/consulta-parcelas-beneficiado?cte=12345');

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Todos os campos obrigatorios');
    }

    public function test_consulta_parcelas_beneficiado_returns_404_when_attempts_find_no_result(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO BENEFICIADO');

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/documentos-digitais/consulta-parcelas-beneficiado?cnpj_cpf_beneficiado=07446758120');

        $response->assertStatus(404)
            ->assertJsonPath('message', 'Nenhum resultado encontrado');
    }

    public function test_consulta_parcelas_beneficiado_flags_invalid_residual_balance_for_dfd(): void
    {
        Carbon::setTestNow('2026-04-08 10:30:40');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO BENEFICIADO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DFD');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $produtoDfdUuid = (string) Str::uuid();

        $this->createProduto($produtoDfdUuid, 'DFD', 'DFD', $posto['pessoa_uuid']);
        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DFD-001',
            status: 'D',
            valor: '100.00',
            faturadoTransportadora: false,
            createdAt: now(),
            produtoUuid: $produtoDfdUuid,
            beneficiadoCpfCnpj: '07446758120',
            saldoResidual: '0',
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/documentos-digitais/consulta-parcelas-beneficiado?cnpj_cpf_beneficiado=07446758120');

        $response->assertOk()
            ->assertJsonPath('data.lancar_carta', true)
            ->assertJsonPath('data.documentos.0.nome_produto', 'FRETE DIGITAL')
            ->assertJsonPath('data.documentos.0.parcelas.0.valor', '0.00')
            ->assertJsonPath('data.documentos.0.parcelas.0.erro', 'Saldo residual invalido.');
    }

    public function test_index_formats_dfd_as_frete_digital_in_response(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO DFD');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DFD');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $produtoDfdUuid = (string) Str::uuid();

        $this->createProduto($produtoDfdUuid, 'DFD', 'DFD', $posto['pessoa_uuid']);

        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DFD-100',
            status: 'L',
            valor: '100.00',
            faturadoTransportadora: false,
            createdAt: now(),
            produtoUuid: $produtoDfdUuid,
        );

        DB::table('lancamento.operacoes')->insert([
            'uuid' => (string) Str::uuid(),
            'valor_utilizado' => '100.00',
            'valor_taxa_beneficiario' => '0',
            'data_utilizacao' => now()->toDateString(),
            'faturado' => false,
            'beneficiario_uuid' => $transportadora['pessoa_uuid'],
            'fatura_uuid' => null,
            'lancamento_item_uuid' => $itemUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento?produto=DFD');

        $response->assertOk()
            ->assertJsonPath('data.0.transportadoras.0.docs.0.produto_codigo', 'FRETE_DIGITAL')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.produto', 'FRETE DIGITAL');
    }

    public function test_documentos_digitais_formats_dfd_as_frete_digital_in_response(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO DOC DFD');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DOC DFD');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $produtoDfdUuid = (string) Str::uuid();

        $this->createProduto($produtoDfdUuid, 'DFD', 'DFD', $posto['pessoa_uuid']);

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DFD-200',
            status: 'L',
            valor: '200.00',
            faturadoTransportadora: false,
            createdAt: now(),
            produtoUuid: $produtoDfdUuid,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/documentos-digitais?produto=DFD');

        $response->assertOk()
            ->assertJsonPath('data.0.produto_codigo', 'FRETE_DIGITAL')
            ->assertJsonPath('data.0.produto', 'FRETE_DIGITAL');
    }

    public function test_resumo_formats_dfd_as_frete_digital_in_response(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO RESUMO DFD');
        $transportadora = $this->createTransportadora('TRANSPORTADORA RESUMO DFD');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $produtoDfdUuid = (string) Str::uuid();

        $this->createProduto($produtoDfdUuid, 'DFD', 'DFD', $posto['pessoa_uuid']);

        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DFD-300',
            status: 'L',
            valor: '300.00',
            faturadoTransportadora: false,
            createdAt: now(),
            produtoUuid: $produtoDfdUuid,
        );

        DB::table('lancamento.operacoes')->insert([
            'uuid' => (string) Str::uuid(),
            'valor_utilizado' => '300.00',
            'valor_taxa_beneficiario' => '0',
            'data_utilizacao' => now()->toDateString(),
            'faturado' => false,
            'beneficiario_uuid' => $transportadora['pessoa_uuid'],
            'fatura_uuid' => null,
            'lancamento_item_uuid' => $itemUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento/resumo?produto=DFD');

        $response->assertOk()
            ->assertJsonPath('produtos.0.codigo', 'FRETE_DIGITAL')
            ->assertJsonPath('produtos.0.nome', 'FRETE DIGITAL');
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user, 'sanctum')->getJson(
            '/api/posto/consulta-lancamento?status=X&per_page=101'
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status', 'per_page']);
    }

    public function test_index_ignores_lancamentos_from_other_postos(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO PRINCIPAL');
        $outroPosto = $this->createPosto('POSTO SECUNDARIO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TESTE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $this->createProduto(self::PRODUTO_FRETE_UUID, 'FRETE', 'FRETE', $posto['pessoa_uuid']);

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '11111',
            status: 'A',
            valor: '100.00',
            faturadoTransportadora: true,
            createdAt: now(),
        );

        $this->createLancamentoItem(
            empresaUuid: $outroPosto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $outroPosto['cpf_cnpj'],
            numeroDoc: '22222',
            status: 'A',
            valor: '200.00',
            faturadoTransportadora: true,
            createdAt: now(),
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')
            ->getJson('/api/posto/consulta-lancamento?produto=FRETE');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.razao_social_posto', 'POSTO PRINCIPAL');
    }

    public function test_index_filters_lancamentos_by_produto(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO FILTRO PRODUTO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA FILTRO');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $this->createProduto(self::PRODUTO_FRETE_UUID, 'FRETE', 'FRETE', $posto['pessoa_uuid']);
        $this->createProduto(self::PRODUTO_FRETE_UUID_ALTERNATIVO, 'FRETE_DIGITAL', 'FRETE DIGITAL', $posto['pessoa_uuid']);

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '77777',
            status: 'A',
            valor: '10.00',
            faturadoTransportadora: true,
            createdAt: now()->subMinute(),
            produtoUuid: self::PRODUTO_FRETE_UUID,
        );

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '77778',
            status: 'A',
            valor: '20.00',
            faturadoTransportadora: true,
            createdAt: now(),
            produtoUuid: self::PRODUTO_FRETE_UUID_ALTERNATIVO,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento?produto=FRETE');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(1, 'data.0.transportadoras.0.docs')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.produto_codigo', 'FRETE')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.numero_doc', '77777');
    }

    public function test_index_lists_all_lancamentos_when_produto_is_not_informed(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO TODOS PRODUTOS');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TODOS');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $this->createProduto(self::PRODUTO_FRETE_UUID, 'FRETE', 'FRETE', $posto['pessoa_uuid']);
        $this->createProduto(self::PRODUTO_FRETE_UUID_ALTERNATIVO, 'OUTRO_PRODUTO', 'OUTRO PRODUTO', $posto['pessoa_uuid']);

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '90001',
            status: 'A',
            valor: '10.00',
            faturadoTransportadora: true,
            createdAt: now()->subMinute(),
            produtoUuid: self::PRODUTO_FRETE_UUID,
        );

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '90002',
            status: 'L',
            valor: '20.00',
            faturadoTransportadora: false,
            createdAt: now(),
            produtoUuid: self::PRODUTO_FRETE_UUID_ALTERNATIVO,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(2, 'data.0.transportadoras.0.docs')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.numero_doc', '90002')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.produto_codigo', 'OUTRO_PRODUTO')
            ->assertJsonPath('data.0.transportadoras.0.docs.1.numero_doc', '90001')
            ->assertJsonPath('data.0.transportadoras.0.docs.1.produto_codigo', 'FRETE');
    }

    public function test_logs_returns_lancamento_item_logs_for_posto_context(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO LOGS');
        $transportadora = $this->createTransportadora('TRANSPORTADORA LOGS');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '55555',
            status: 'A',
            valor: '10.00',
            faturadoTransportadora: true,
            createdAt: now(),
        );

        DB::table('faturamento.conferencia_log')->insert([
            'uuid' => (string) Str::uuid(),
            'lancamento_item_uuid' => $itemUuid,
            'usuario_uuid' => $user->uuid,
            'acao' => 'CADASTRAR',
            'mudancas' => json_encode([
                'transportadora_uuid' => [
                    'before' => null,
                    'after' => $transportadora['pessoa_uuid'],
                ],
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento/'.$itemUuid.'/logs');

        $response->assertOk()
            ->assertJsonPath('data.0.acao', 'CADASTRAR')
            ->assertJsonPath('data.0.usuario_nome', $user->nome)
            ->assertJsonPath('data.0.usuario_email', $user->email);
    }

    public function test_show_returns_lancamento_item_details_for_posto_context(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO DETALHE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DETALHE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $produtoUuid = (string) Str::uuid();
        $this->createProduto($produtoUuid, 'DETALHE', 'PRODUTO DETALHE', $posto['pessoa_uuid']);
        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '77777',
            status: 'A',
            valor: '12.34',
            faturadoTransportadora: true,
            createdAt: now(),
            produtoUuid: $produtoUuid,
        );
        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento/'.$itemUuid);

        $response->assertOk()
            ->assertJsonPath('data.uuid', $itemUuid)
            ->assertJsonPath('data.numero_doc', '77777')
            ->assertJsonPath('data.valor', '12.34')
            ->assertJsonPath('data.produto_nome', 'PRODUTO DETALHE')
            ->assertJsonPath('data.razao_social_transportadora', 'TRANSPORTADORA DETALHE')
            ->assertJsonPath('data.cpf_cnpj_transportadora', $transportadora['cpf_cnpj'])
            ->assertJsonPath('data.faturado_transportadora', true);
    }

    public function test_logs_rejects_items_from_other_posto(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO LOGS');
        $outroPosto = $this->createPosto('POSTO ESTRANHO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA LOGS');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $outroPosto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $outroPosto['cpf_cnpj'],
            numeroDoc: '66666',
            status: 'A',
            valor: '10.00',
            faturadoTransportadora: true,
            createdAt: now(),
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento/'.$itemUuid.'/logs');

        $response->assertStatus(404)
            ->assertJsonPath('message', 'Lancamento nao encontrado.');
    }

    public function test_show_rejects_items_from_other_posto(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO DETALHE');
        $outroPosto = $this->createPosto('POSTO ESTRANHO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DETALHE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $outroPosto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $outroPosto['cpf_cnpj'],
            numeroDoc: '88888',
            status: 'A',
            valor: '12.34',
            faturadoTransportadora: true,
            createdAt: now(),
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/consulta-lancamento/'.$itemUuid);

        $response->assertStatus(404)
            ->assertJsonPath('message', 'Lancamento nao encontrado.');
    }

    public function test_route_uses_sanctum_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/posto/consulta-lancamento', 'GET')
        );

        $this->assertContains('auth:sanctum', $route->gatherMiddleware());
    }

    public function test_show_route_uses_sanctum_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/posto/consulta-lancamento/'.Str::uuid(), 'GET')
        );

        $this->assertContains('auth:sanctum', $route->gatherMiddleware());
    }

    public function test_resumo_route_uses_sanctum_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/posto/consulta-lancamento/resumo', 'GET')
        );

        $this->assertContains('auth:sanctum', $route->gatherMiddleware());
    }

    public function test_consulta_parcelas_beneficiado_route_uses_sanctum_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/posto/documentos-digitais/consulta-parcelas-beneficiado', 'GET')
        );

        $this->assertContains('auth:sanctum', $route->gatherMiddleware());
    }

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => preg_replace('/\D/', '', (string) fake()->unique()->numerify('111444777##')),
            'senha' => Hash::make('Senha@123'),
            'email' => fake()->unique()->safeEmail(),
            'nome' => 'Usuario Posto',
            'status' => true,
        ]);
    }

    private function createPosto(string $nome): array
    {
        $pessoa = Pessoa::factory()->posto()->create([
            'nome' => $nome,
            'ativo' => true,
        ]);

        $empresaUuid = (string) Str::uuid();

        Empresa::create([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoa->uuid,
            'ativo' => true,
        ]);

        return [
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoa->uuid,
            'cpf_cnpj' => (string) DB::table('crm.pessoa')->where('uuid', $pessoa->uuid)->value('cpf_cnpj'),
        ];
    }

    private function createTransportadora(string $nome): array
    {
        $pessoa = Pessoa::factory()->pessoaJuridica()->transportadora()->create([
            'nome' => $nome,
            'ativo' => true,
        ]);

        return [
            'pessoa_uuid' => $pessoa->uuid,
            'cpf_cnpj' => (string) DB::table('crm.pessoa')->where('uuid', $pessoa->uuid)->value('cpf_cnpj'),
        ];
    }

    private function createTipoDocumento(string $nome, string $sigla): string
    {
        $uuid = (string) Str::uuid();

        DB::table('faturamento.tipo_documento')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'sigla' => $sigla,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createProduto(string $uuid, string $codigo, string $nome, string $pessoaUuid): void
    {
        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'codigo' => $codigo,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createLancamentoItem(
        string $empresaUuid,
        string $transportadoraUuid,
        string $tipoDocumentoUuid,
        string $postoCnpj,
        string $numeroDoc,
        string $status,
        string $valor,
        bool $faturadoTransportadora,
        Carbon $createdAt,
        string $produtoUuid = self::PRODUTO_FRETE_UUID,
        ?string $beneficiadoCpfCnpj = null,
        ?string $saldoResidual = null,
    ): string {
        $lancamentoUuid = (string) Str::uuid();
        $itemUuid = (string) Str::uuid();

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $lancamentoUuid,
            'numero_doc' => $numeroDoc,
            'produto_uuid' => $produtoUuid,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        DB::table('lancamento.lancamento_item')->insert([
            'uuid' => $itemUuid,
            'valor' => $valor,
            'data' => $createdAt,
            'lancamento_beneficiario_status' => $status,
            'lancamento_status' => $status,
            'saldo_residual' => $saldoResidual ?? '0',
            'conferido' => false,
            'valor_taxa_posto_transp' => '0',
            'valor_taxa_transportadora' => '0',
            'cnpj_cpf_beneficiario' => $beneficiadoCpfCnpj ?? $postoCnpj,
            'token' => (string) Str::uuid(),
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'complemento_uuid' => null,
            'empresa_uuid' => $empresaUuid,
            'transportadora_uuid' => $transportadoraUuid,
            'faturado_transportadora' => $faturadoTransportadora,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => $lancamentoUuid,
            'data_aprovacao' => $status === 'A' ? $createdAt : null,
            'peso_chegada' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return $itemUuid;
    }

    private function createCiotLancamentoConsulta(
        string $empresaUuid,
        string $transportadoraUuid,
        string $tipoSaldoUuid,
        string $tipoAdiantamentoUuid,
        bool $consumido = false,
        string $status = 'L',
        string $numeroDocumento = 'DOC-98765',
        string $placa = 'BRA2E19',
    ): void {
        $now = now();
        $lancamentoUuid = '98765000-0000-4000-8000-000000000001';

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $lancamentoUuid,
            'numero_unico' => 1002,
            'numero_doc' => $numeroDocumento,
            'produto_uuid' => self::PRODUTO_CIOT_UUID,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $items = [
            ['uuid' => (string) Str::uuid(), 'tipo_documento_uuid' => $tipoSaldoUuid, 'valor' => '1500.00'],
            ['uuid' => (string) Str::uuid(), 'tipo_documento_uuid' => $tipoAdiantamentoUuid, 'valor' => '500.00'],
        ];
        $beneficiarioUuid = (string) DB::table('crm.empresa')->where('uuid', $empresaUuid)->value('pessoa_uuid');

        foreach ($items as $item) {
            DB::table('lancamento.lancamento_item')->insert([
                'uuid' => $item['uuid'],
                'valor' => $item['valor'],
                'data' => $now,
                'lancamento_beneficiario_status' => $status,
                'lancamento_status' => $status,
                'saldo_residual' => $item['valor'],
                'conferido' => false,
                'valor_taxa_posto_transp' => '0',
                'valor_taxa_transportadora' => '0',
                'cnpj_cpf_beneficiario' => '07446758120',
                'token' => (string) Str::uuid(),
                'motivo_reprovacao_uuid' => null,
                'tipo_documento_uuid' => $item['tipo_documento_uuid'],
                'complemento_uuid' => null,
                'empresa_uuid' => $empresaUuid,
                'transportadora_uuid' => $transportadoraUuid,
                'faturado_transportadora' => false,
                'fatura_transportadora_uuid' => null,
                'lancamento_uuid' => $lancamentoUuid,
                'data_aprovacao' => null,
                'peso_chegada' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if ($consumido) {
            foreach ($items as $item) {
                DB::table('lancamento.operacoes')->insert([
                    'uuid' => (string) Str::uuid(),
                    'valor_utilizado' => $item['valor'],
                    'valor_taxa_beneficiario' => '0',
                    'data_utilizacao' => $now->toDateString(),
                    'faturado' => false,
                    'beneficiario_uuid' => $beneficiarioUuid,
                    'fatura_uuid' => null,
                    'lancamento_item_uuid' => $item['uuid'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        DB::table('lancamento.lancamento_integracao')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'tipo_operacao_integracao' => 'PADRAO',
            'status_operacional' => 'EMITIDO',
            'payload_entrada_json' => json_encode([
                'obs' => 'Documento com parcelas disponíveis',
                'contratado' => [
                    'celular' => '67988888888',
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_motorista')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'motorista_pessoa_uuid' => null,
            'cpf' => '07446758120',
            'nome' => 'Motorista Lyzi',
            'celular' => '67999999999',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_proprietario')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'proprietario_pessoa_uuid' => null,
            'cpf_cnpj' => '11222333000181',
            'nome' => 'Lyzi LTDA',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_beneficiario')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'tipo_beneficiario' => 'M',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $veiculoUuid = (string) Str::uuid();

        DB::table('lancamento.veiculo')->insert([
            'uuid' => $veiculoUuid,
            'rntrc' => '12345678',
            'placa' => $placa,
            'tipo' => 'CAVALO',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_veiculo')->insert([
            'uuid' => (string) Str::uuid(),
            'lancamento_uuid' => $lancamentoUuid,
            'veiculo_uuid' => $veiculoUuid,
            'veiculo_tipo' => 'CAVALO',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function userWithContext(User $user, array $contexto): User
    {
        $token = $user->createToken('access_token', ['access'])->accessToken;

        $token->forceFill([
            'contexto_tipo_pessoa' => $contexto['contexto_tipo_pessoa'] ?? null,
            'contexto_pessoa_uuid' => $contexto['contexto_pessoa_uuid'] ?? null,
        ])->save();

        return $user->withAccessToken($token);
    }

    private function createAuthContextForPosto(string $userUuid, string $pessoaUuid): void
    {
        $grupoTipoUuid = (string) DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', 'posto')
            ->value('uuid');

        $grupoUuid = (string) Str::uuid();

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $grupoUuid,
            'nome' => 'Grupo Posto Teste',
            'tipo_pessoa_permitido_uuid' => $grupoTipoUuid,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        DB::table('autorizacao.usuario_empresarial_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $userUuid,
            'grupo_empresarial_uuid' => $grupoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('autorizacao.grupo_empresarial')->insert([
            'uuid' => (string) Str::uuid(),
            'grupo_empresarial_uuid' => $grupoUuid,
            'pessoa_uuid' => $pessoaUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
