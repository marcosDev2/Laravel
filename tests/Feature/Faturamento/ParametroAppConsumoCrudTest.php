<?php

namespace Tests\Feature\Faturamento;

use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ParametroAppConsumoCrudTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_defaults_index_returns_paginated_response(): void
    {
        $user = $this->createAuthenticatedUser();
        $produtoA = $this->createProdutoServico('PRODUTO DEFAULT A');
        $produtoB = $this->createProdutoServico('PRODUTO DEFAULT B');
        $now = now();

        DB::table('faturamento.parametro_app_consumo_default')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'tipo_parceiro' => 'motorista',
                'produto_servicos_uuid' => $produtoA,
                'taxa' => '0.80',
                'max_consumos_total' => 10,
                'max_consumos_dia' => 2,
                'tipo_pagamento_default' => 'pix',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'tipo_parceiro' => 'frotista',
                'produto_servicos_uuid' => $produtoB,
                'taxa' => '1.20',
                'max_consumos_total' => 8,
                'max_consumos_dia' => 1,
                'tipo_pagamento_default' => 'deposito_conta',
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/faturamento/parametros-app-consumo/defaults');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonCount(2, 'data');
    }

    public function test_store_default_deactivates_previous_active_for_same_tipo_parceiro_and_produto(): void
    {
        $user = $this->createAuthenticatedUser();
        $produtoUuid = $this->createProdutoServico('PRODUTO DEFAULT UNICO');
        $existingUuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.parametro_app_consumo_default')->insert([
            'uuid' => $existingUuid,
            'tipo_parceiro' => 'motorista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '0.80',
            'max_consumos_total' => 10,
            'max_consumos_dia' => 2,
            'tipo_pagamento_default' => 'pix',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/faturamento/parametros-app-consumo/defaults', [
                'tipo_parceiro' => 'motorista',
                'produto_servicos_uuid' => $produtoUuid,
                'taxa' => 1.10,
                'max_consumos_total' => 12,
                'max_consumos_dia' => 3,
                'tipo_pagamento_default' => 'deposito_conta',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.tipo_parceiro', 'motorista')
            ->assertJsonPath('data.produto_servicos_uuid', $produtoUuid)
            ->assertJsonPath('data.ativo', true);

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_default', [
            'uuid' => $existingUuid,
            'ativo' => false,
        ]);

        $this->assertSame(1, DB::table('faturamento.parametro_app_consumo_default')
            ->where('tipo_parceiro', 'motorista')
            ->where('produto_servicos_uuid', $produtoUuid)
            ->where('ativo', true)
            ->count());
    }

    public function test_destroy_default_inactivates_record(): void
    {
        $user = $this->createAuthenticatedUser();
        $produtoUuid = $this->createProdutoServico('PRODUTO DEFAULT DELETE');
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.parametro_app_consumo_default')->insert([
            'uuid' => $uuid,
            'tipo_parceiro' => 'motorista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '0.80',
            'max_consumos_total' => 10,
            'max_consumos_dia' => 2,
            'tipo_pagamento_default' => 'pix',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/faturamento/parametros-app-consumo/defaults/{$uuid}");

        $response->assertNoContent();

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_default', [
            'uuid' => $uuid,
            'ativo' => false,
        ]);
    }

    public function test_update_default_updates_fields(): void
    {
        $user = $this->createAuthenticatedUser();
        $produtoUuid = $this->createProdutoServico('PRODUTO DEFAULT UPDATE');
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.parametro_app_consumo_default')->insert([
            'uuid' => $uuid,
            'tipo_parceiro' => 'motorista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '0.80',
            'max_consumos_total' => 10,
            'max_consumos_dia' => 2,
            'tipo_pagamento_default' => 'pix',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/faturamento/parametros-app-consumo/defaults/{$uuid}", [
                'taxa' => 1.40,
                'max_consumos_total' => 14,
                'tipo_pagamento_default' => 'deposito_conta',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.taxa', '1.40')
            ->assertJsonPath('data.max_consumos_total', 14)
            ->assertJsonPath('data.tipo_pagamento_default', 'deposito_conta');
    }

    public function test_pessoas_index_filters_by_documento(): void
    {
        $user = $this->createAuthenticatedUser();
        $produtoUuid = $this->createProdutoServico('PRODUTO PESSOA FILTER');
        $pessoaA = $this->createPessoa('MOTORISTA FILTER A', '05519351112');
        $pessoaB = $this->createPessoa('MOTORISTA FILTER B', '84539241026');
        $now = now();

        DB::table('faturamento.parametro_app_consumo_pessoa')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $pessoaA,
                'tipo_parceiro' => 'motorista',
                'produto_servicos_uuid' => $produtoUuid,
                'taxa' => '0.80',
                'max_consumos_total' => 10,
                'max_consumos_dia' => 2,
                'tipo_pagamento_default' => 'pix',
                'origem' => 'manual',
                'parametro_app_consumo_default_uuid' => null,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $pessoaB,
                'tipo_parceiro' => 'motorista',
                'produto_servicos_uuid' => $produtoUuid,
                'taxa' => '1.20',
                'max_consumos_total' => 8,
                'max_consumos_dia' => 1,
                'tipo_pagamento_default' => 'deposito_conta',
                'origem' => 'manual',
                'parametro_app_consumo_default_uuid' => null,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/faturamento/parametros-app-consumo/pessoas?documento=055.193.511-12');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pessoa_uuid', $pessoaA);
    }

    public function test_store_pessoa_override_deactivates_previous_active_for_same_pessoa_and_produto(): void
    {
        $user = $this->createAuthenticatedUser();
        $produtoUuid = $this->createProdutoServico('PRODUTO OVERRIDE');
        $pessoaUuid = $this->createPessoa('MOTORISTA OVERRIDE', '05519351112');
        $existingUuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.parametro_app_consumo_pessoa')->insert([
            'uuid' => $existingUuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo_parceiro' => 'motorista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '0.80',
            'max_consumos_total' => 10,
            'max_consumos_dia' => 2,
            'tipo_pagamento_default' => 'pix',
            'origem' => 'default',
            'parametro_app_consumo_default_uuid' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/faturamento/parametros-app-consumo/pessoas', [
                'pessoa_uuid' => $pessoaUuid,
                'tipo_parceiro' => 'motorista',
                'produto_servicos_uuid' => $produtoUuid,
                'taxa' => 1.35,
                'max_consumos_total' => 15,
                'max_consumos_dia' => 4,
                'tipo_pagamento_default' => 'deposito_conta',
                'origem' => 'manual',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.pessoa_uuid', $pessoaUuid)
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.origem', 'manual');

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_pessoa', [
            'uuid' => $existingUuid,
            'ativo' => false,
        ]);

        $this->assertSame(1, DB::table('faturamento.parametro_app_consumo_pessoa')
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('produto_servicos_uuid', $produtoUuid)
            ->where('ativo', true)
            ->count());
    }

    public function test_destroy_pessoa_override_inactivates_record(): void
    {
        $user = $this->createAuthenticatedUser();
        $produtoUuid = $this->createProdutoServico('PRODUTO DELETE PESSOA');
        $pessoaUuid = $this->createPessoa('MOTORISTA DELETE', '05519351112');
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.parametro_app_consumo_pessoa')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo_parceiro' => 'motorista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '0.80',
            'max_consumos_total' => 10,
            'max_consumos_dia' => 2,
            'tipo_pagamento_default' => 'pix',
            'origem' => 'manual',
            'parametro_app_consumo_default_uuid' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/faturamento/parametros-app-consumo/pessoas/{$uuid}");

        $response->assertNoContent();

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_pessoa', [
            'uuid' => $uuid,
            'ativo' => false,
        ]);
    }

    public function test_update_pessoa_override_updates_fields(): void
    {
        $user = $this->createAuthenticatedUser();
        $produtoUuid = $this->createProdutoServico('PRODUTO UPDATE PESSOA');
        $pessoaUuid = $this->createPessoa('MOTORISTA UPDATE', '05519351112');
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.parametro_app_consumo_pessoa')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo_parceiro' => 'motorista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '0.80',
            'max_consumos_total' => 10,
            'max_consumos_dia' => 2,
            'tipo_pagamento_default' => 'pix',
            'origem' => 'manual',
            'parametro_app_consumo_default_uuid' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/faturamento/parametros-app-consumo/pessoas/{$uuid}", [
                'taxa' => 1.55,
                'max_consumos_dia' => 5,
                'tipo_pagamento_default' => 'deposito_conta',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.taxa', '1.55')
            ->assertJsonPath('data.max_consumos_dia', 5)
            ->assertJsonPath('data.tipo_pagamento_default', 'deposito_conta');
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('param-app-consumo.%d@example.com', self::$sequence),
            'nome' => 'USUARIO PARAM APP CONSUMO '.self::$sequence,
            'cpf' => str_pad((string) (15000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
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

    private function createProdutoServico(string $nome): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'codigo' => Str::upper(Str::slug($nome, '_')),
            'ativo' => true,
            'categoria_produto_servicos_uuid' => null,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        return $uuid;
    }
}
