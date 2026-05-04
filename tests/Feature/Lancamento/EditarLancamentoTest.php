<?php

namespace Tests\Feature\Lancamento;

use App\Http\Middleware\RequireAuthContext;
use App\Actions\Faturamento\Conferencia\ShowLancamentoAction;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class EditarLancamentoTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_edit_route_updates_lancamento_and_registers_log(): void
    {
        Storage::fake(config('filesystems.default'));
        Carbon::setTestNow('2026-04-16 10:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO EDICAO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA EDICAO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoSaldoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DOC-OLD',
            status: 'L',
            valor: '150.00',
            updatedAt: now()->subMinutes(10)
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->patch('/api/lancamento/'.$lancamentoItemUuid.'/editar', [
                'numero_doc' => '00012345',
                'tipo_documento_uuid' => $tipoAdiantamentoUuid,
                'valor' => '321.99',
                'arquivos' => [
                    UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf'),
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('sucesso', 'Lancamento alterado com sucesso!')
            ->assertJsonCount(1, 'arquivos');

        $this->assertDatabaseHas('lancamento.lancamento', [
            'uuid' => DB::table('lancamento.lancamento_item')->where('uuid', $lancamentoItemUuid)->value('lancamento_uuid'),
            'numero_doc' => '12345',
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $lancamentoItemUuid,
            'tipo_documento_uuid' => $tipoAdiantamentoUuid,
            'peso_chegada' => null,
            'valor' => '321.99',
            'lancamento_status' => 'L',
        ]);

        $this->assertDatabaseHas('faturamento.conferencia_log', [
            'lancamento_item_uuid' => $lancamentoItemUuid,
            'usuario_uuid' => $user->uuid,
            'acao' => 'A',
        ]);

        $storedFiles = Storage::disk(config('filesystems.default'))->allFiles();
        $this->assertNotEmpty($storedFiles);
        $this->assertStringStartsWith('lancamento/anexo-edicao/'.$lancamentoItemUuid.'/', $storedFiles[0]);
    }

    public function test_edit_route_moves_existing_anexos_when_numero_doc_changes(): void
    {
        Carbon::setTestNow('2026-04-16 10:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO ANEXO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA ANEXO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoSaldoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DOC-ANTIGO',
            status: 'L',
            valor: '150.00',
            updatedAt: now()->subMinutes(10)
        );

        DB::table('lancamento.lancamento_anexos')->insert([
            'uuid' => (string) Str::uuid(),
            'parcelamento_serial' => 'DOC-ANTIGO',
            'data_anexo' => now()->toDateString(),
            'usuario_anexo' => $user->uuid,
            'anexo' => 'anexo-antigo.pdf',
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ]);

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/editar', [
            'numero_doc' => 'DOC-NOVO',
            'tipo_documento_uuid' => $tipoSaldoUuid,
            'valor' => 100,
            'peso_chegada' => 1,
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('lancamento.lancamento_anexos', [
            'parcelamento_serial' => 'DOC-NOVO',
            'anexo' => 'anexo-antigo.pdf',
        ]);

        $this->assertDatabaseMissing('lancamento.lancamento_anexos', [
            'parcelamento_serial' => 'DOC-ANTIGO',
            'anexo' => 'anexo-antigo.pdf',
        ]);

        $docs = app(ShowLancamentoAction::class)->execute($lancamentoItemUuid)['data']['docs'];

        $this->assertContains('anexo-antigo.pdf', $docs);
    }

    public function test_edit_route_recalculates_liberado_when_tipo_documento_changes(): void
    {
        Carbon::setTestNow('2026-04-16 10:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO LIBERADO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA LIBERADO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $this->markTipoDocumentoAsLiberado($tipoAdiantamentoUuid);

        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoSaldoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DOC-LIBERADO',
            status: 'L',
            valor: '150.00',
            updatedAt: now()->subMinutes(10)
        );

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $lancamentoItemUuid,
            'liberado' => false,
        ]);

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/editar', [
            'numero_doc' => 'DOC-LIBERADO-EDIT',
            'tipo_documento_uuid' => $tipoAdiantamentoUuid,
            'valor' => 200,
        ]);

        $response->assertOk()
            ->assertJsonPath('sucesso', 'Lancamento alterado com sucesso!');

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $lancamentoItemUuid,
            'tipo_documento_uuid' => $tipoAdiantamentoUuid,
            'liberado' => true,
        ]);
    }

    public function test_edit_route_requires_posto_context(): void
    {
        Carbon::setTestNow('2026-04-16 10:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO CONTEXTO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA CONTEXTO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoSaldoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DOC-CONTEXTO',
            status: 'L',
            valor: '150.00',
            updatedAt: now()->subMinutes(10)
        );

        $response = $this->withoutMiddleware(RequireAuthContext::class)
            ->actingAs($this->userWithContext($user, [
                'contexto_tipo_pessoa' => 'empresa',
                'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
            ]), 'sanctum')
            ->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/editar', [
                'valor' => 100,
            ]);

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Apenas usuarios posto podem alterar lancamentos de posto.');
    }

    public function test_edit_route_blocks_when_updated_in_last_five_minutes(): void
    {
        Carbon::setTestNow('2026-04-16 10:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO 5 MIN');
        $transportadora = $this->createTransportadora('TRANSPORTADORA 5 MIN');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoSaldoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DOC-5MIN',
            status: 'L',
            valor: '100.00',
            updatedAt: now()->subMinutes(3)
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/editar', [
            'numero_doc' => 'DOC-EDIT-5MIN',
            'tipo_documento_uuid' => $tipoSaldoUuid,
            'valor' => 300,
            'peso_chegada' => 10,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ainda nao passaram 5 minutos desde a ultima alteracao.');
    }

    public function test_edit_route_blocks_when_lancamento_is_outside_conference_period(): void
    {
        Carbon::setTestNow('2026-04-16 10:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO PERIODO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA PERIODO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoSaldoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DOC-PERIODO',
            status: 'L',
            valor: '100.00',
            updatedAt: now()->subMonth()->setTime(8, 0)
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/editar', [
            'numero_doc' => 'DOC-PERIODO-EDIT',
            'tipo_documento_uuid' => $tipoSaldoUuid,
            'valor' => 100,
            'peso_chegada' => 10,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Este lancamento ja passou do periodo de conferencia, impossivel realizar alteracao!');
    }

    public function test_edit_route_returns_not_found_for_lancamento_from_another_posto(): void
    {
        Carbon::setTestNow('2026-04-16 10:00:00');

        $user = $this->createUser();
        $postoAtual = $this->createPosto('POSTO ATUAL');
        $outroPosto = $this->createPosto('POSTO OUTRO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA OUTRO POSTO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $outroPosto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoSaldoUuid,
            postoCnpj: $outroPosto['cpf_cnpj'],
            numeroDoc: 'DOC-OUTRO-POSTO',
            status: 'L',
            valor: '100.00',
            updatedAt: now()->subMinutes(10)
        );

        $this->createAuthContextForPosto($user->uuid, $postoAtual['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $postoAtual['pessoa_uuid'],
        ]), 'sanctum')->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/editar', [
            'numero_doc' => 'DOC-VALIDO',
            'tipo_documento_uuid' => $tipoSaldoUuid,
            'valor' => 100,
            'peso_chegada' => 9,
        ]);

        $response->assertStatus(404)
            ->assertJsonPath('message', 'Lancamento nao foi encontrado!');
    }

    public function test_edit_route_validates_peso_chegada_for_saldo_documents(): void
    {
        Carbon::setTestNow('2026-04-16 10:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO PESO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA PESO');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoSaldoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DOC-PESO',
            status: 'L',
            valor: '100.00',
            updatedAt: now()->subMinutes(10)
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/editar', [
            'numero_doc' => 'DOC-PESO-EDIT',
            'tipo_documento_uuid' => $tipoSaldoUuid,
            'valor' => 100,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['peso_chegada']);
    }

    public function test_edit_route_keeps_existing_peso_chegada_when_tipo_is_saldo_and_payload_omits_field(): void
    {
        Carbon::setTestNow('2026-04-16 10:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO PESO EXISTENTE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA PESO EXISTENTE');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoSaldoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DOC-PESO-EXISTENTE',
            status: 'L',
            valor: '100.00',
            updatedAt: now()->subMinutes(10)
        );

        DB::table('lancamento.lancamento_item')
            ->where('uuid', $lancamentoItemUuid)
            ->update(['peso_chegada' => 8.123]);

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/editar', [
            'numero_doc' => 'DOC-PESO-EXISTENTE-EDIT',
            'tipo_documento_uuid' => $tipoSaldoUuid,
            'valor' => 110,
        ]);

        $response->assertOk()
            ->assertJsonPath('sucesso', 'Lancamento alterado com sucesso!');

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $lancamentoItemUuid,
            'peso_chegada' => '8.123',
            'valor' => '110.00',
        ]);
    }

    public function test_edit_route_blocks_duplicate_numero_doc_transportadora_tipo(): void
    {
        Carbon::setTestNow('2026-04-16 10:00:00');

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO DUPLICIDADE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DUPLICIDADE');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoSaldoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DOC-ORIGINAL',
            status: 'L',
            valor: '100.00',
            updatedAt: now()->subMinutes(10)
        );

        $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoSaldoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'DOC-DUPLICADO',
            status: 'L',
            valor: '100.00',
            updatedAt: now()->subMinutes(10)
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/editar', [
            'numero_doc' => 'DOC-DUPLICADO',
            'tipo_documento_uuid' => $tipoSaldoUuid,
            'valor' => 100,
            'peso_chegada' => 1,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ja existe um lancamento com o mesmo CTE, transportadora e tipo.');
    }

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => preg_replace('/\D/', '', (string) fake()->unique()->numerify('111444777##')),
            'senha' => Hash::make('Senha@123'),
            'email' => fake()->unique()->safeEmail(),
            'nome' => 'Usuario Edicao Lancamento',
            'status' => true,
        ]);
    }

    /**
     * @return array{empresa_uuid: string, pessoa_uuid: string, cpf_cnpj: string}
     */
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

    /**
     * @return array{pessoa_uuid: string, cpf_cnpj: string}
     */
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

    private function markTipoDocumentoAsLiberado(string $tipoDocumentoUuid): void
    {
        DB::table('faturamento.tipo_documento_liberado')->insert([
            'uuid' => (string) Str::uuid(),
            'tipo_documento_uuid' => $tipoDocumentoUuid,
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
        \Illuminate\Support\Carbon $updatedAt,
    ): string {
        $lancamentoUuid = (string) Str::uuid();
        $itemUuid = (string) Str::uuid();
        $createdAt = $updatedAt->copy()->subHour();

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $lancamentoUuid,
            'numero_doc' => $numeroDoc,
            'produto_uuid' => (string) Str::uuid(),
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ]);

        DB::table('lancamento.lancamento_item')->insert([
            'uuid' => $itemUuid,
            'valor' => $valor,
            'data' => $createdAt->toDateString(),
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
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => $lancamentoUuid,
            'data_aprovacao' => null,
            'peso_chegada' => null,
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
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
            'nome' => 'Grupo Posto Edicao',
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
