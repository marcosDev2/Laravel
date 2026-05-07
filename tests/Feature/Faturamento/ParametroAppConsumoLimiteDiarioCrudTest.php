<?php

namespace Tests\Feature\Faturamento;

use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ParametroAppConsumoLimiteDiarioCrudTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_defaults_index_returns_paginated_response(): void
    {
        $user = $this->createAuthenticatedUser();
        $now = now();

        DB::table('faturamento.parametro_app_consumo_limite_diario_default')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'tipo_parceiro' => 'motorista',
                'max_consumos_dia' => 2,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'tipo_parceiro' => 'frotista',
                'max_consumos_dia' => 1,
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/faturamento/parametros-app-consumo/limites-diarios/defaults')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonCount(2, 'data');
    }

    public function test_store_default_deactivates_previous_active_for_same_tipo_parceiro(): void
    {
        $user = $this->createAuthenticatedUser();
        $existingUuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.parametro_app_consumo_limite_diario_default')->insert([
            'uuid' => $existingUuid,
            'tipo_parceiro' => 'motorista',
            'max_consumos_dia' => 2,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/faturamento/parametros-app-consumo/limites-diarios/defaults', [
                'tipo_parceiro' => 'motorista',
                'max_consumos_dia' => 3,
            ])
            ->assertCreated()
            ->assertJsonPath('data.tipo_parceiro', 'motorista')
            ->assertJsonPath('data.max_consumos_dia', 3);

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_limite_diario_default', [
            'uuid' => $existingUuid,
            'ativo' => false,
        ]);
    }

    public function test_update_default_updates_fields(): void
    {
        $user = $this->createAuthenticatedUser();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.parametro_app_consumo_limite_diario_default')->insert([
            'uuid' => $uuid,
            'tipo_parceiro' => 'motorista',
            'max_consumos_dia' => 2,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/faturamento/parametros-app-consumo/limites-diarios/defaults/{$uuid}", [
                'max_consumos_dia' => 5,
            ])
            ->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.max_consumos_dia', 5);
    }

    public function test_pessoas_index_filters_by_documento(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaA = $this->createPessoa('MOTORISTA LIMITE A', '05519351112');
        $pessoaB = $this->createPessoa('MOTORISTA LIMITE B', '84539241026');
        $now = now();

        DB::table('faturamento.parametro_app_consumo_limite_diario_pessoa')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $pessoaA,
                'tipo_parceiro' => 'motorista',
                'max_consumos_dia' => 2,
                'origem' => 'manual',
                'parametro_app_consumo_limite_diario_default_uuid' => null,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $pessoaB,
                'tipo_parceiro' => 'motorista',
                'max_consumos_dia' => 1,
                'origem' => 'manual',
                'parametro_app_consumo_limite_diario_default_uuid' => null,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/faturamento/parametros-app-consumo/limites-diarios/pessoas?documento=055.193.511-12')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pessoa_uuid', $pessoaA);
    }

    public function test_store_pessoa_override_deactivates_previous_active_for_same_pessoa_and_tipo_parceiro(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoa('MOTORISTA LIMITE OVERRIDE', '05519351112');
        $existingUuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.parametro_app_consumo_limite_diario_pessoa')->insert([
            'uuid' => $existingUuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo_parceiro' => 'motorista',
            'max_consumos_dia' => 2,
            'origem' => 'default',
            'parametro_app_consumo_limite_diario_default_uuid' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/faturamento/parametros-app-consumo/limites-diarios/pessoas', [
                'pessoa_uuid' => $pessoaUuid,
                'tipo_parceiro' => 'motorista',
                'max_consumos_dia' => 4,
                'origem' => 'manual',
            ])
            ->assertCreated()
            ->assertJsonPath('data.pessoa_uuid', $pessoaUuid)
            ->assertJsonPath('data.max_consumos_dia', 4)
            ->assertJsonPath('data.origem', 'manual');

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_limite_diario_pessoa', [
            'uuid' => $existingUuid,
            'ativo' => false,
        ]);
    }

    public function test_destroy_pessoa_override_inactivates_record(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaUuid = $this->createPessoa('MOTORISTA LIMITE DELETE', '05519351112');
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.parametro_app_consumo_limite_diario_pessoa')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo_parceiro' => 'motorista',
            'max_consumos_dia' => 2,
            'origem' => 'manual',
            'parametro_app_consumo_limite_diario_default_uuid' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/faturamento/parametros-app-consumo/limites-diarios/pessoas/{$uuid}")
            ->assertNoContent();

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_limite_diario_pessoa', [
            'uuid' => $uuid,
            'ativo' => false,
        ]);
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('param-app-consumo-limite.%d@example.com', self::$sequence),
            'nome' => 'USUARIO PARAM LIMITE '.self::$sequence,
            'cpf' => str_pad((string) (16000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }

    private function createPessoa(string $nome, string $cpf): string
    {
        $pessoa = Pessoa::query()->create([
            'uuid' => (string) Str::uuid(),
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => $cpf,
            'pf_pj' => 'PF',
            'nome' => $nome,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => true,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'ativo' => true,
        ]);

        return $pessoa->uuid;
    }
}
