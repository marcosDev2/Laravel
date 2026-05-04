<?php

namespace Tests\Feature\Faturamento;

use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class TipoDocumentoLiberadoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_tipo_documento_liberado_with_nested_tipo_documento(): void
    {
        $user = $this->createAuthenticatedUser();
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $registroUuid = $this->createTipoDocumentoLiberado($tipoDocumentoUuid);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/faturamento/tabela-de-apoio/tipos-documento-liberados');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonPath('data.0.uuid', $registroUuid)
            ->assertJsonPath('data.0.tipo_documento_uuid', $tipoDocumentoUuid)
            ->assertJsonPath('data.0.tipo_documento.nome', 'SALDO')
            ->assertJsonPath('data.0.tipo_documento.sigla', 'SD');
    }

    public function test_show_returns_tipo_documento_liberado(): void
    {
        $user = $this->createAuthenticatedUser();
        $tipoDocumentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $registroUuid = $this->createTipoDocumentoLiberado($tipoDocumentoUuid);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/faturamento/tabela-de-apoio/tipos-documento-liberados/{$registroUuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $registroUuid)
            ->assertJsonPath('data.tipo_documento_uuid', $tipoDocumentoUuid)
            ->assertJsonPath('data.tipo_documento.sigla', 'AD');
    }

    public function test_store_creates_tipo_documento_liberado_and_syncs_historical_items(): void
    {
        $user = $this->createAuthenticatedUser();
        $posto = $this->createPosto('POSTO STORE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA STORE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $itemUuid = $this->createLancamentoItem($posto['empresa_uuid'], $transportadora['pessoa_uuid'], $tipoDocumentoUuid, $posto['cpf_cnpj']);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuid,
            'liberado' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/faturamento/tabela-de-apoio/tipos-documento-liberados', [
                'tipo_documento_uuid' => $tipoDocumentoUuid,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.tipo_documento_uuid', $tipoDocumentoUuid)
            ->assertJsonPath('data.tipo_documento.nome', 'SALDO');

        $this->assertDatabaseHas('faturamento.tipo_documento_liberado', [
            'tipo_documento_uuid' => $tipoDocumentoUuid,
        ]);
        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuid,
            'liberado' => true,
        ]);
    }

    public function test_store_rejects_duplicate_tipo_documento_uuid(): void
    {
        $user = $this->createAuthenticatedUser();
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $this->createTipoDocumentoLiberado($tipoDocumentoUuid);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/faturamento/tabela-de-apoio/tipos-documento-liberados', [
                'tipo_documento_uuid' => $tipoDocumentoUuid,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['tipo_documento_uuid']);
    }

    public function test_update_moves_liberacao_to_new_tipo_documento_and_recalculates_items(): void
    {
        $user = $this->createAuthenticatedUser();
        $posto = $this->createPosto('POSTO UPDATE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA UPDATE');
        $tipoDocumentoAntigoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoDocumentoNovoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $registroUuid = $this->createTipoDocumentoLiberado($tipoDocumentoAntigoUuid);
        $itemAntigoUuid = $this->createLancamentoItem($posto['empresa_uuid'], $transportadora['pessoa_uuid'], $tipoDocumentoAntigoUuid, $posto['cpf_cnpj']);
        $itemNovoUuid = $this->createLancamentoItem($posto['empresa_uuid'], $transportadora['pessoa_uuid'], $tipoDocumentoNovoUuid, $posto['cpf_cnpj']);

        DB::table('lancamento.lancamento_item')
            ->where('uuid', $itemAntigoUuid)
            ->update(['liberado' => true]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/faturamento/tabela-de-apoio/tipos-documento-liberados/{$registroUuid}", [
                'tipo_documento_uuid' => $tipoDocumentoNovoUuid,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.tipo_documento_uuid', $tipoDocumentoNovoUuid)
            ->assertJsonPath('data.tipo_documento.sigla', 'AD');

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemAntigoUuid,
            'liberado' => false,
        ]);
        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemNovoUuid,
            'liberado' => true,
        ]);
    }

    public function test_destroy_removes_tipo_documento_liberado_and_syncs_items_to_false(): void
    {
        $user = $this->createAuthenticatedUser();
        $posto = $this->createPosto('POSTO DESTROY');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DESTROY');
        $tipoDocumentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $registroUuid = $this->createTipoDocumentoLiberado($tipoDocumentoUuid);
        $itemUuid = $this->createLancamentoItem($posto['empresa_uuid'], $transportadora['pessoa_uuid'], $tipoDocumentoUuid, $posto['cpf_cnpj']);

        DB::table('lancamento.lancamento_item')
            ->where('uuid', $itemUuid)
            ->update(['liberado' => true]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/faturamento/tabela-de-apoio/tipos-documento-liberados/{$registroUuid}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('faturamento.tipo_documento_liberado', [
            'uuid' => $registroUuid,
        ]);
        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuid,
            'liberado' => false,
        ]);
    }

    private function createAuthenticatedUser(): User
    {
        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('tipo-documento-liberado.%s@example.com', Str::lower(Str::random(8))),
            'nome' => 'USUARIO TIPO DOCUMENTO LIBERADO',
            'cpf' => preg_replace('/\D/', '', (string) fake()->unique()->numerify('111444777##')),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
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

    private function createTipoDocumentoLiberado(string $tipoDocumentoUuid): string
    {
        $uuid = (string) Str::uuid();

        DB::table('faturamento.tipo_documento_liberado')->insert([
            'uuid' => $uuid,
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    /**
     * @return array{empresa_uuid:string,pessoa_uuid:string,cpf_cnpj:string}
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
     * @return array{pessoa_uuid:string}
     */
    private function createTransportadora(string $nome): array
    {
        $pessoa = Pessoa::factory()->pessoaJuridica()->transportadora()->create([
            'nome' => $nome,
            'ativo' => true,
        ]);

        return [
            'pessoa_uuid' => $pessoa->uuid,
        ];
    }

    private function createLancamentoItem(
        string $empresaUuid,
        string $transportadoraUuid,
        string $tipoDocumentoUuid,
        string $postoCnpj,
    ): string {
        $lancamentoUuid = (string) Str::uuid();
        $itemUuid = (string) Str::uuid();
        $produtoUuid = (string) Str::uuid();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $produtoUuid,
            'nome' => 'PRODUTO TESTE '.Str::upper(Str::random(6)),
            'codigo' => 'FRETE',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $lancamentoUuid,
            'numero_doc' => 'DOC-'.Str::upper(Str::random(6)),
            'produto_uuid' => $produtoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.lancamento_item')->insert([
            'uuid' => $itemUuid,
            'valor' => '100.00',
            'data' => now()->toDateString(),
            'lancamento_beneficiario_status' => 'D',
            'lancamento_status' => 'L',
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
            'liberado' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $itemUuid;
    }
}
