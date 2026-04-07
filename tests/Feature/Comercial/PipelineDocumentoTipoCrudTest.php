<?php

namespace Tests\Feature\Comercial;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PipelineDocumentoTipoCrudTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_index_returns_paginated_document_type_list(): void
    {
        $user = $this->createAuthenticatedUser();
        $this->createDocumentoTipo('CONTRATO SOCIAL', 2, true, false);
        $this->createDocumentoTipo('DRE', 1, true, true);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/comercial/documento-tipos');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonPath('data.0.nome', 'DRE')
            ->assertJsonPath('data.1.nome', 'CONTRATO SOCIAL');
    }

    public function test_store_creates_active_document_type_and_reorders_existing_active_items(): void
    {
        $user = $this->createAuthenticatedUser();
        $firstUuid = $this->createDocumentoTipo('CONTRATO SOCIAL', 1, true, false);
        $secondUuid = $this->createDocumentoTipo('FICHA CADASTRAL', 2, true, false);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/documento-tipos', [
                'nome' => '  Contrato de Análise  ',
                'somente_transportadora' => false,
                'ordem' => 2,
            ]);

        $createdUuid = (string) $response->json('data.uuid');

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'CONTRATO DE ANÁLISE')
            ->assertJsonPath('data.somente_transportadora', false)
            ->assertJsonPath('data.ordem', 2)
            ->assertJsonPath('data.ativo', true);

        $this->assertActiveOrder([
            $firstUuid => 1,
            $createdUuid => 2,
            $secondUuid => 3,
        ]);
    }

    public function test_store_places_active_document_type_at_end_when_order_is_out_of_range(): void
    {
        $user = $this->createAuthenticatedUser();
        $firstUuid = $this->createDocumentoTipo('CONTRATO SOCIAL', 1, true, false);
        $secondUuid = $this->createDocumentoTipo('FICHA CADASTRAL', 2, true, false);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/documento-tipos', [
                'nome' => '  DRE  ',
                'somente_transportadora' => true,
                'ordem' => 99,
            ]);

        $createdUuid = (string) $response->json('data.uuid');

        $response->assertCreated()
            ->assertJsonPath('data.ordem', 3);

        $this->assertActiveOrder([
            $firstUuid => 1,
            $secondUuid => 2,
            $createdUuid => 3,
        ]);
    }

    public function test_store_creates_inactive_document_type_without_reordering_active_items(): void
    {
        $user = $this->createAuthenticatedUser();
        $firstUuid = $this->createDocumentoTipo('CONTRATO SOCIAL', 1, true, false);
        $secondUuid = $this->createDocumentoTipo('FICHA CADASTRAL', 2, true, false);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/documento-tipos', [
                'nome' => '  DRE  ',
                'somente_transportadora' => true,
                'ordem' => 1,
                'ativo' => false,
            ]);

        $createdUuid = (string) $response->json('data.uuid');

        $response->assertCreated()
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.ordem', 1);

        $this->assertActiveOrder([
            $firstUuid => 1,
            $secondUuid => 2,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_documento_tipo', [
            'uuid' => $createdUuid,
            'ativo' => false,
            'ordem' => 1,
        ]);
    }

    public function test_store_returns_422_for_duplicate_nome(): void
    {
        $user = $this->createAuthenticatedUser();
        $this->createDocumentoTipo('FICHA CADASTRAL', 1, true, false);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/documento-tipos', [
                'nome' => 'ficha cadastral',
                'somente_transportadora' => false,
                'ordem' => 2,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ja existe um tipo de documento com este nome.');
    }

    public function test_update_moves_active_document_type_up_and_reorders_sequence(): void
    {
        $user = $this->createAuthenticatedUser();
        $firstUuid = $this->createDocumentoTipo('CONTRATO SOCIAL', 1, true, false);
        $secondUuid = $this->createDocumentoTipo('FICHA CADASTRAL', 2, true, false);
        $thirdUuid = $this->createDocumentoTipo('DRE', 3, true, true);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/documento-tipos/{$thirdUuid}", [
                'nome' => '  DRE  ',
                'somente_transportadora' => true,
                'ordem' => 1,
                'ativo' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.uuid', $thirdUuid)
            ->assertJsonPath('data.ordem', 1);

        $this->assertActiveOrder([
            $thirdUuid => 1,
            $firstUuid => 2,
            $secondUuid => 3,
        ]);
    }

    public function test_update_moves_active_document_type_down_and_reorders_sequence(): void
    {
        $user = $this->createAuthenticatedUser();
        $firstUuid = $this->createDocumentoTipo('CONTRATO SOCIAL', 1, true, false);
        $secondUuid = $this->createDocumentoTipo('FICHA CADASTRAL', 2, true, false);
        $thirdUuid = $this->createDocumentoTipo('DRE', 3, true, true);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/documento-tipos/{$firstUuid}", [
                'nome' => '  Contrato Social  ',
                'somente_transportadora' => false,
                'ordem' => 3,
                'ativo' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.uuid', $firstUuid)
            ->assertJsonPath('data.ordem', 3);

        $this->assertActiveOrder([
            $secondUuid => 1,
            $thirdUuid => 2,
            $firstUuid => 3,
        ]);
    }

    public function test_update_places_active_document_type_at_end_when_order_is_out_of_range(): void
    {
        $user = $this->createAuthenticatedUser();
        $firstUuid = $this->createDocumentoTipo('CONTRATO SOCIAL', 1, true, false);
        $secondUuid = $this->createDocumentoTipo('FICHA CADASTRAL', 2, true, false);
        $thirdUuid = $this->createDocumentoTipo('DRE', 3, true, true);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/documento-tipos/{$secondUuid}", [
                'nome' => '  Ficha Cadastral  ',
                'somente_transportadora' => false,
                'ordem' => 99,
                'ativo' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.ordem', 3);

        $this->assertActiveOrder([
            $firstUuid => 1,
            $thirdUuid => 2,
            $secondUuid => 3,
        ]);
    }

    public function test_update_activates_inactive_document_type_and_inserts_it_into_active_sequence(): void
    {
        $user = $this->createAuthenticatedUser();
        $firstUuid = $this->createDocumentoTipo('CONTRATO SOCIAL', 1, true, false);
        $secondUuid = $this->createDocumentoTipo('FICHA CADASTRAL', 2, true, false);
        $inactiveUuid = $this->createDocumentoTipo('DRE', 9, false, true);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/documento-tipos/{$inactiveUuid}", [
                'nome' => '  DRE  ',
                'somente_transportadora' => true,
                'ordem' => 2,
                'ativo' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.ordem', 2);

        $this->assertActiveOrder([
            $firstUuid => 1,
            $inactiveUuid => 2,
            $secondUuid => 3,
        ]);
    }

    public function test_update_inactivates_active_document_type_and_compacts_active_sequence(): void
    {
        $user = $this->createAuthenticatedUser();
        $firstUuid = $this->createDocumentoTipo('CONTRATO SOCIAL', 1, true, false);
        $secondUuid = $this->createDocumentoTipo('FICHA CADASTRAL', 2, true, false);
        $thirdUuid = $this->createDocumentoTipo('DRE', 3, true, true);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/documento-tipos/{$secondUuid}", [
                'nome' => '  Ficha Cadastral  ',
                'somente_transportadora' => false,
                'ordem' => 8,
                'ativo' => false,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.ordem', 8);

        $this->assertActiveOrder([
            $firstUuid => 1,
            $thirdUuid => 2,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_documento_tipo', [
            'uuid' => $secondUuid,
            'ativo' => false,
            'ordem' => 8,
        ]);
    }

    public function test_update_keeps_inactive_document_type_out_of_active_reordering(): void
    {
        $user = $this->createAuthenticatedUser();
        $firstUuid = $this->createDocumentoTipo('CONTRATO SOCIAL', 1, true, false);
        $secondUuid = $this->createDocumentoTipo('FICHA CADASTRAL', 2, true, false);
        $inactiveUuid = $this->createDocumentoTipo('DRE', 9, false, true);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/documento-tipos/{$inactiveUuid}", [
                'nome' => '  DRE AJUSTADO  ',
                'somente_transportadora' => true,
                'ordem' => 1,
                'ativo' => false,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', 'DRE AJUSTADO')
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.ordem', 1);

        $this->assertActiveOrder([
            $firstUuid => 1,
            $secondUuid => 2,
        ]);
    }

    public function test_destroy_soft_deletes_active_document_type_and_compacts_sequence(): void
    {
        $user = $this->createAuthenticatedUser();
        $firstUuid = $this->createDocumentoTipo('CONTRATO SOCIAL', 1, true, false);
        $secondUuid = $this->createDocumentoTipo('FICHA CADASTRAL', 2, true, false);
        $thirdUuid = $this->createDocumentoTipo('DRE', 3, true, true);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/documento-tipos/{$secondUuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.pipeline_documento_tipo', ['uuid' => $secondUuid]);
        $this->assertActiveOrder([
            $firstUuid => 1,
            $thirdUuid => 2,
        ]);
    }

    public function test_destroy_soft_deletes_inactive_document_type_without_reordering_active_sequence(): void
    {
        $user = $this->createAuthenticatedUser();
        $firstUuid = $this->createDocumentoTipo('CONTRATO SOCIAL', 1, true, false);
        $secondUuid = $this->createDocumentoTipo('FICHA CADASTRAL', 2, true, false);
        $inactiveUuid = $this->createDocumentoTipo('DRE', 7, false, true);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/documento-tipos/{$inactiveUuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.pipeline_documento_tipo', ['uuid' => $inactiveUuid]);
        $this->assertActiveOrder([
            $firstUuid => 1,
            $secondUuid => 2,
        ]);
    }

    private function createDocumentoTipo(
        string $nome,
        int $ordem,
        bool $ativo,
        bool $somenteTransportadora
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

    /**
     * @param array<string, int> $expectedOrder
     */
    private function assertActiveOrder(array $expectedOrder): void
    {
        $actualOrder = DB::table('comercial.pipeline_documento_tipo')
            ->where('ativo', true)
            ->whereNull('deleted_at')
            ->orderBy('ordem')
            ->orderBy('nome')
            ->orderBy('uuid')
            ->pluck('ordem', 'uuid')
            ->map(fn ($ordem) => (int) $ordem)
            ->all();

        $this->assertSame($expectedOrder, $actualOrder);
        $this->assertSame(range(1, count($expectedOrder)), array_values($actualOrder));
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('pipeline-documento-tipo.%d@example.com', self::$sequence),
            'nome' => 'USUARIO PIPELINE DOCUMENTO TIPO '.self::$sequence,
            'cpf' => str_pad((string) (11000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }
}
