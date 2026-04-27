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

class ProtocoloControllerTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUTO_FRETE_UUID = '44dbc15c-819a-4427-ac7c-c90fb652119e';

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_finalize_creates_posto_protocolo_and_list_item(): void
    {
        Carbon::setTestNow('2026-04-23 10:30:00');

        $user = $this->createUser();
        $posto = $this->createPosto('AUTO POSTO TESTE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TESTE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $this->createProduto(self::PRODUTO_FRETE_UUID, 'FRETE_DIGITAL', 'FRETE DIGITAL');

        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12345',
            status: 'A',
            valor: '123.45',
            faturadoTransportadora: false,
            createdAt: now(),
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $user = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $createItems = $this->actingAs($user, 'sanctum')
            ->getJson('/api/posto/protocolos/criar-itens?search=12345');

        $createItems->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.numero_doc', '12345')
            ->assertJsonPath('data.0.produto_nome', 'FRETE DIGITAL');

        $finalize = $this->actingAs($user, 'sanctum')->postJson('/api/posto/protocolos/finalizar', [
            'uuids' => [$itemUuid],
            'observacoes' => 'Gerado pelo posto',
        ]);

        $finalize->assertCreated()
            ->assertJsonPath('data.quantidade_documentos', 1)
            ->assertJsonPath('data.status', 'Enviado')
            ->assertJsonCount(1, 'data.protocolo_lancamentos');

        $protocolUuid = $finalize->json('data.uuid');

        $list = $this->actingAs($user, 'sanctum')->getJson('/api/posto/protocolos');

        $list->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $protocolUuid)
            ->assertJsonPath('data.0.status', 'Enviado')
            ->assertJsonPath('data.0.quantidade_documentos', 1);

        $detail = $this->actingAs($user, 'sanctum')->getJson("/api/posto/protocolos/{$protocolUuid}");

        $detail->assertOk()
            ->assertJsonPath('data.uuid', $protocolUuid)
            ->assertJsonPath('data.status', 'Enviado')
            ->assertJsonCount(1, 'data.protocolo_lancamentos');
    }

    public function test_sem_identificacao_creates_unidentified_protocolo(): void
    {
        Carbon::setTestNow('2026-04-23 11:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('AUTO POSTO TESTE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TESTE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $this->createProduto(self::PRODUTO_FRETE_UUID, 'FRETE_DIGITAL', 'FRETE DIGITAL');

        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12346',
            status: 'A',
            valor: '99.99',
            faturadoTransportadora: false,
            createdAt: now(),
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $user = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/posto/protocolos/sem-identificacao', [
            'uuids' => [$itemUuid],
            'remetente' => 'REMETENTE TESTE',
            'observacoes' => 'Sem identificação',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'Enviado')
            ->assertJsonPath('data.dados_envio.posto.identificado', false)
            ->assertJsonPath('data.dados_envio.posto.remetente', 'REMETENTE TESTE');
    }

    public function test_store_creates_open_protocol_and_marks_selected_create_item(): void
    {
        Carbon::setTestNow('2026-04-23 12:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('AUTO POSTO TESTE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TESTE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $this->createProduto(self::PRODUTO_FRETE_UUID, 'FRETE_DIGITAL', 'FRETE DIGITAL');

        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12347',
            status: 'A',
            valor: '150.00',
            faturadoTransportadora: false,
            createdAt: now(),
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $user = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/posto/protocolos', [
            'uuids' => [$itemUuid],
            'observacoes' => 'Salvo para continuar depois',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'Em aberto')
            ->assertJsonPath('data.quantidade_documentos', 1)
            ->assertJsonPath('data.dados_envio.posto.uuids.0', $itemUuid)
            ->assertJsonCount(1, 'data.protocolo_lancamentos');

        $protocolUuid = $response->json('data.uuid');

        $list = $this->actingAs($user, 'sanctum')->getJson('/api/posto/protocolos');

        $list->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $protocolUuid)
            ->assertJsonPath('data.0.status', 'Em aberto');

        $createItems = $this->actingAs($user, 'sanctum')
            ->getJson("/api/posto/protocolos/criar-itens?protocolo_uuid={$protocolUuid}&search=12347");

        $createItems->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $itemUuid)
            ->assertJsonPath('data.0.selecionado', true);
    }

    public function test_update_open_protocol_replaces_saved_items(): void
    {
        Carbon::setTestNow('2026-04-23 13:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('AUTO POSTO TESTE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TESTE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $this->createProduto(self::PRODUTO_FRETE_UUID, 'FRETE_DIGITAL', 'FRETE DIGITAL');

        $firstItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12348',
            status: 'A',
            valor: '50.00',
            faturadoTransportadora: false,
            createdAt: now(),
        );
        $secondItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12349',
            status: 'A',
            valor: '75.00',
            faturadoTransportadora: false,
            createdAt: now()->addMinute(),
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $user = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $created = $this->actingAs($user, 'sanctum')->postJson('/api/posto/protocolos', [
            'uuids' => [$firstItemUuid],
        ]);
        $protocolUuid = $created->json('data.uuid');

        $updated = $this->actingAs($user, 'sanctum')->putJson("/api/posto/protocolos/{$protocolUuid}", [
            'uuids' => [$secondItemUuid],
            'observacoes' => 'Selecao revisada',
        ]);

        $updated->assertOk()
            ->assertJsonPath('data.uuid', $protocolUuid)
            ->assertJsonPath('data.status', 'Em aberto')
            ->assertJsonPath('data.quantidade_documentos', 1)
            ->assertJsonPath('data.dados_envio.posto.uuids.0', $secondItemUuid)
            ->assertJsonCount(1, 'data.protocolo_lancamentos');

        $secondLancamentoUuid = (string) DB::table('lancamento.lancamento_item')
            ->where('uuid', $secondItemUuid)
            ->value('lancamento_uuid');

        $this->assertSame(1, DB::table('protocolo.protocolo_lancamento')->where('protocolo_uuid', $protocolUuid)->count());
        $this->assertTrue(DB::table('protocolo.protocolo_lancamento')
            ->where('protocolo_uuid', $protocolUuid)
            ->where('lancamento_uuid', $secondLancamentoUuid)
            ->exists());
    }

    public function test_finalize_with_open_protocol_reuses_current_protocol(): void
    {
        Carbon::setTestNow('2026-04-23 14:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('AUTO POSTO TESTE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TESTE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $this->createProduto(self::PRODUTO_FRETE_UUID, 'FRETE_DIGITAL', 'FRETE DIGITAL');

        $firstItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12350',
            status: 'A',
            valor: '50.00',
            faturadoTransportadora: false,
            createdAt: now(),
        );
        $secondItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: '12351',
            status: 'A',
            valor: '75.00',
            faturadoTransportadora: false,
            createdAt: now()->addMinute(),
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $user = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $created = $this->actingAs($user, 'sanctum')->postJson('/api/posto/protocolos', [
            'uuids' => [$firstItemUuid],
        ]);
        $protocolUuid = $created->json('data.uuid');

        $finalized = $this->actingAs($user, 'sanctum')->postJson('/api/posto/protocolos/finalizar', [
            'protocolo_uuid' => $protocolUuid,
            'uuids' => [$secondItemUuid],
            'observacoes' => 'Finalizado apos continuacao',
        ]);

        $finalized->assertCreated()
            ->assertJsonPath('data.uuid', $protocolUuid)
            ->assertJsonPath('data.status', 'Enviado')
            ->assertJsonPath('data.quantidade_documentos', 1)
            ->assertJsonPath('data.dados_envio.posto.uuids.0', $secondItemUuid)
            ->assertJsonCount(1, 'data.protocolo_lancamentos');

        $list = $this->actingAs($user, 'sanctum')->getJson('/api/posto/protocolos');

        $list->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $protocolUuid)
            ->assertJsonPath('data.0.status', 'Enviado');
    }

    private function createUser(): User
    {
        return User::query()->create([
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

    private function createProduto(string $uuid, string $codigo, string $nome): void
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
            'saldo_residual' => '0',
            'conferido' => false,
            'valor_taxa_posto_transp' => '0',
            'valor_taxa_transportadora' => '0',
            'cnpj_cpf_beneficiario' => $postoCnpj,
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
