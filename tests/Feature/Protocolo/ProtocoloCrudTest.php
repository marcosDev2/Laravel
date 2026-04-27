<?php

namespace Tests\Feature\Protocolo;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProtocoloCrudTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_lote_crud_via_api(): void
    {
        $user = $this->createAuthenticatedUser();

        $store = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/lotes', [
            'codigo' => '  lote-001  ',
        ]);

        $store->assertCreated()
            ->assertJsonPath('data.codigo', 'LOTE-001');

        $uuid = $store->json('data.uuid');

        $index = $this->actingAs($user, 'sanctum')->getJson('/api/protocolo/lotes');

        $index->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.codigo', 'LOTE-001');

        $show = $this->actingAs($user, 'sanctum')->getJson("/api/protocolo/lotes/{$uuid}");

        $show->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.codigo', 'LOTE-001');

        $update = $this->actingAs($user, 'sanctum')->putJson("/api/protocolo/lotes/{$uuid}", [
            'codigo' => '  lote-002  ',
        ]);

        $update->assertOk()
            ->assertJsonPath('data.codigo', 'LOTE-002');

        $delete = $this->actingAs($user, 'sanctum')->deleteJson("/api/protocolo/lotes/{$uuid}");

        $delete->assertNoContent();

        $this->assertDatabaseMissing('protocolo.lote', [
            'uuid' => $uuid,
        ]);
    }

    public function test_protocolo_crud_via_api(): void
    {
        $user = $this->createAuthenticatedUser();
        $loteUuid = (string) Str::uuid();
        $now = now();

        DB::table('protocolo.lote')->insert([
            'uuid' => $loteUuid,
            'codigo' => 'LOTE-BASE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $store = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/protocolos', [
            'lote_uuid' => $loteUuid,
            'codigo' => 'PROTO-001',
            'barcode' => '7891234567890',
            'recepcao' => true,
            'pre_triagem' => false,
            'triagem' => false,
            'expedicao' => false,
            'cancelado' => false,
            'despacho' => false,
            'finalizado' => false,
            'observacao' => 'Registro inicial',
        ]);

        $store->assertCreated()
            ->assertJsonPath('data.lote_uuid', $loteUuid)
            ->assertJsonPath('data.codigo', 'PROTO-001');

        $uuid = $store->json('data.uuid');

        $index = $this->actingAs($user, 'sanctum')->getJson('/api/protocolo/protocolos');

        $index->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.lote_codigo', 'LOTE-BASE')
            ->assertJsonPath('data.0.status', 'RECEPCIONADO');

        $show = $this->actingAs($user, 'sanctum')->getJson("/api/protocolo/protocolos/{$uuid}");

        $show->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.lote_uuid', $loteUuid);

        $update = $this->actingAs($user, 'sanctum')->putJson("/api/protocolo/protocolos/{$uuid}", [
            'barcode' => '7890000000000',
            'finalizado' => true,
        ]);

        $update->assertOk()
            ->assertJsonPath('data.codigo', 'PROTO-001')
            ->assertJsonPath('data.barcode', '7890000000000')
            ->assertJsonPath('data.finalizado', true)
            ->assertJsonPath('data.observacao', 'REGISTRO INICIAL');

        $delete = $this->actingAs($user, 'sanctum')->deleteJson("/api/protocolo/protocolos/{$uuid}");

        $delete->assertNoContent();

        $this->assertDatabaseMissing('protocolo.protocolo', [
            'uuid' => $uuid,
        ]);
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('protocolo-%d@example.com', self::$sequence),
            'nome' => 'USUARIO PROTOCOLO ' . self::$sequence,
            'cpf' => str_pad((string) (29000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }
}
