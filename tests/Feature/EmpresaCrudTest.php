<?php

namespace Tests\Feature;

use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmpresaCrudTest extends TestCase
{
    use RefreshDatabase;

    private function criarPessoaJuridica(array $override = []): array
    {
        $uuid = (string) Str::uuid();
        $now = now();

        $data = array_merge([
            'uuid' => $uuid,
            'cpf_cnpj' => Str::random(14),
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Teste LTDA',
            'cliente' => false,
            'fornecedor' => false,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $override);

        $id = DB::table('crm.pessoa')->insertGetId($data);

        return ['id' => $id, 'uuid' => $data['uuid'], 'nome' => $data['nome']];
    }

    private function criarEmpresa(string $pessoaUuid, array $override = []): array
    {
        $uuid = (string) Str::uuid();
        $now = now();

        $data = array_merge([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $override);

        $id = DB::table('crm.empresa')->insertGetId($data);

        return ['id' => $id, 'uuid' => $data['uuid'], 'pessoa_uuid' => $pessoaUuid];
    }

    public function test_index_returns_list_of_empresas(): void
    {
        $pessoa1 = $this->criarPessoaJuridica(['nome' => 'Empresa A', 'cpf_cnpj' => '11111111000111']);
        $pessoa2 = $this->criarPessoaJuridica(['nome' => 'Empresa B', 'cpf_cnpj' => '22222222000122']);

        $this->criarEmpresa($pessoa1['uuid']);
        $this->criarEmpresa($pessoa2['uuid']);

        $response = $this->getJson('/api/crm/empresas');

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
    }

    public function test_show_returns_empresa_with_pessoa(): void
    {
        $pessoa = $this->criarPessoaJuridica(['nome' => 'Empresa Detalhes', 'cpf_cnpj' => '33333333000133']);
        $empresa = $this->criarEmpresa($pessoa['uuid']);

        $response = $this->getJson("/api/crm/empresas/{$empresa['uuid']}");

        $response->assertStatus(200);
        $response->assertJsonFragment(['uuid' => $empresa['uuid']]);
    }

    public function test_store_creates_empresa_with_pessoa_vinculada(): void
    {
        $pessoa = $this->criarPessoaJuridica(['nome' => 'Nova Empresa', 'cpf_cnpj' => '44444444000144']);

        $payload = [
            'pessoa_uuid' => $pessoa['uuid'],
            'ativo' => true,
        ];

        $response = $this->postJson('/api/crm/empresas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.empresa', [
            'pessoa_uuid' => $pessoa['uuid'],
            'ativo' => true,
        ]);
    }

    public function test_store_fails_with_invalid_pessoa_uuid(): void
    {
        $payload = [
            'pessoa_uuid' => '00000000-0000-0000-0000-000000099999',
            'ativo' => true,
        ];

        $response = $this->postJson('/api/crm/empresas', $payload);

        $response->assertStatus(422);
    }

    public function test_store_fails_with_pessoa_fisica(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        // Criando uma Pessoa Física
        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = [
            'pessoa_uuid' => $uuid,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/crm/empresas', $payload);

        // Deve falhar porque pessoa física não pode ser empresa
        $response->assertStatus(422);
    }

    public function test_store_fails_with_duplicate_pessoa(): void
    {
        $pessoa = $this->criarPessoaJuridica(['nome' => 'Empresa Duplicada', 'cpf_cnpj' => '55555555000155']);
        $this->criarEmpresa($pessoa['uuid']);

        $payload = [
            'pessoa_uuid' => $pessoa['uuid'],
            'ativo' => true,
        ];

        $response = $this->postJson('/api/crm/empresas', $payload);

        // Deve falhar porque pessoa já está vinculada a uma empresa
        $response->assertStatus(422);
    }

    public function test_update_updates_empresa(): void
    {
        $pessoa = $this->criarPessoaJuridica(['nome' => 'Empresa Update', 'cpf_cnpj' => '66666666000166']);
        $empresa = $this->criarEmpresa($pessoa['uuid'], ['ativo' => true]);

        $payload = [
            'ativo' => false,
        ];

        $response = $this->putJson("/api/crm/empresas/{$empresa['uuid']}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('crm.empresa', [
            'uuid' => $empresa['uuid'],
            'ativo' => false,
        ]);
    }

    public function test_destroy_soft_deletes_empresa(): void
    {
        $pessoa = $this->criarPessoaJuridica(['nome' => 'Empresa Delete', 'cpf_cnpj' => '77777777000177']);
        $empresa = $this->criarEmpresa($pessoa['uuid']);

        $response = $this->deleteJson("/api/crm/empresas/{$empresa['uuid']}");

        $response->assertStatus(200);

        $this->assertSoftDeleted('crm.empresa', ['uuid' => $empresa['uuid']]);
    }

    public function test_empresa_belongs_to_pessoa(): void
    {
        $pessoa = $this->criarPessoaJuridica(['nome' => 'Empresa Relação', 'cpf_cnpj' => '88888888000188']);
        $empresa = $this->criarEmpresa($pessoa['uuid']);

        $empresaModel = Empresa::find($empresa['id']);

        $this->assertNotNull($empresaModel->pessoa);
        $this->assertEquals($pessoa['nome'], $empresaModel->pessoa->nome);
    }

    public function test_pessoa_has_one_empresa(): void
    {
        $pessoa = $this->criarPessoaJuridica(['nome' => 'Empresa HasOne', 'cpf_cnpj' => '99999999000199']);
        $empresa = $this->criarEmpresa($pessoa['uuid']);

        $pessoaModel = Pessoa::find($pessoa['id']);

        $this->assertNotNull($pessoaModel->pessoaEmpresa);
        $this->assertEquals($empresa['uuid'], $pessoaModel->pessoaEmpresa->uuid);
    }
}
