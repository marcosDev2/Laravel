<?php

namespace Tests\Unit\Repository\Crm\Pessoa;

use App\Models\Crm\Email;
use App\Models\Crm\Pessoa;
use App\Models\Crm\Telefone;
use App\Repositories\Crm\PessoaRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Str;
use Illuminate\Pagination\LengthAwarePaginator;

class PessoaRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private PessoaRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = app(PessoaRepository::class);
    }

    public function test_paginate_returns_paginated_results(): void
    {
        // Criar algumas pessoas
        Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
        ]);

        Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa ABC Ltda',
            'fornecedor' => true,
        ]);

        $result = $this->repo->paginate();

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals(2, $result->total());
    }

    public function test_paginate_filters_by_pf_pj(): void
    {
        Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
        ]);

        Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa ABC Ltda',
            'fornecedor' => true,
        ]);

        $result = $this->repo->paginate([], ['pf_pj' => 'PF']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals($this->upper('João da Silva'), $result->items()[0]->nome);
    }

    public function test_paginate_filters_by_tipo(): void
    {
        Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'Cliente João',
            'cliente' => true,
            'fornecedor' => false,
        ]);

        Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Fornecedor Empresa',
            'cliente' => false,
            'fornecedor' => true,
        ]);

        $clientes = $this->repo->paginate([], ['cliente' => true]);
        $fornecedores = $this->repo->paginate([], ['fornecedor' => true]);

        $this->assertEquals(1, $clientes->total());
        $this->assertEquals($this->upper('Cliente João'), $clientes->items()[0]->nome);

        $this->assertEquals(1, $fornecedores->total());
        $this->assertEquals($this->upper('Fornecedor Empresa'), $fornecedores->items()[0]->nome);
    }

    public function test_paginate_searches_by_nome(): void
    {
        Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
        ]);

        Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa ABC Ltda',
            'fornecedor' => true,
        ]);

        $result = $this->repo->paginate(['nome' => 'João']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals($this->upper('João da Silva'), $result->items()[0]->nome);
    }

    public function test_paginate_searches_by_cpf_cnpj(): void
    {
        Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
        ]);

        Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa ABC Ltda',
            'fornecedor' => true,
        ]);

        $result = $this->repo->paginate(['cpf_cnpj' => '12345678901']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals($this->upper('João da Silva'), $result->items()[0]->nome);
    }

    public function test_paginate_loads_emails_and_telefones(): void
    {
        $pessoa = Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
        ]);

        Telefone::create([
            'uuid' => Str::uuid(),
            'pessoa_uuid' => $pessoa->uuid,
            'tipo' => 'Comercial',
            'telefone' => '65999990000',
            'principal' => true,
            'ativo' => true,
        ]);

        Email::create([
            'uuid' => Str::uuid(),
            'pessoa_uuid' => $pessoa->uuid,
            'tipo' => 'Comercial',
            'email' => 'joao@example.com',
            'principal' => true,
            'ativo' => true,
        ]);

        $result = $this->repo->paginate();
        $found = $result->items()[0];

        $this->assertTrue($found->relationLoaded('telefones'));
        $this->assertTrue($found->relationLoaded('emails'));
        $this->assertCount(1, $found->telefones);
        $this->assertCount(1, $found->emails);
    }

    public function test_findByUuidOrFail_returns_pessoa_with_relations(): void
    {
        $uuid = Str::uuid();

        $pessoa = Pessoa::create([
            'uuid' => $uuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
        ]);

        $found = $this->repo->findByUuidOrFail($uuid);

        $this->assertEquals($pessoa->id, $found->id);
        $this->assertEquals($this->upper('João da Silva'), $found->nome);

        // Verificar que as relações foram carregadas
        $this->assertTrue($found->relationLoaded('fisica'));
        $this->assertTrue($found->relationLoaded('juridica'));
        $this->assertTrue($found->relationLoaded('enderecos'));
        $this->assertTrue($found->relationLoaded('telefones'));
        $this->assertTrue($found->relationLoaded('emails'));
        $this->assertTrue($found->relationLoaded('contatos'));
        $this->assertTrue($found->relationLoaded('dadosBancarios'));
        $this->assertTrue($found->relationLoaded('sociosVinculos'));
        $this->assertTrue($found->relationLoaded('empresasComoSocio'));
    }

    public function test_findById_returns_pessoa(): void
    {
        $pessoa = Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
        ]);

        $found = $this->repo->findById($pessoa->id);

        $this->assertEquals($pessoa->id, $found->id);
        $this->assertEquals($this->upper('João da Silva'), $found->nome);
    }

    public function test_existsByCpfCnpj_returns_true_when_exists(): void
    {
        Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
        ]);

        $exists = $this->repo->existsByCpfCnpj('12345678901');

        $this->assertTrue($exists);
    }

    public function test_existsByCpfCnpj_returns_false_when_not_exists(): void
    {
        $exists = $this->repo->existsByCpfCnpj('99999999999');

        $this->assertFalse($exists);
    }

    public function test_existsByCpfCnpj_ignores_specified_id(): void
    {
        $pessoa1 = Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
        ]);

        $pessoa2 = Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '98765432100',
            'pf_pj' => 'PF',
            'nome' => 'Maria Santos',
            'cliente' => true,
        ]);

        // Deve retornar false quando ignora o próprio ID
        $exists = $this->repo->existsByCpfCnpj('12345678901', $pessoa1->id);

        $this->assertFalse($exists);
    }

    public function test_existsByRuc_returns_true_when_exists(): void
    {
        Pessoa::create([
            'uuid' => Str::uuid(),
            'internacional' => true,
            'ruc' => '12345678901234',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Internacional',
            'cliente' => true,
        ]);

        $exists = $this->repo->existsByRuc('12345678901234');

        $this->assertTrue($exists);
    }

    public function test_existsByRuc_returns_false_when_not_exists(): void
    {
        $exists = $this->repo->existsByRuc('99999999999999');

        $this->assertFalse($exists);
    }

    public function test_existsByRuc_ignores_specified_id(): void
    {
        $pessoa1 = Pessoa::create([
            'uuid' => Str::uuid(),
            'internacional' => true,
            'ruc' => '12345678901234',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Internacional 1',
            'cliente' => true,
        ]);

        $pessoa2 = Pessoa::create([
            'uuid' => Str::uuid(),
            'internacional' => true,
            'ruc' => '98765432109876',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Internacional 2',
            'cliente' => true,
        ]);

        // Deve retornar false quando ignora o próprio ID
        $exists = $this->repo->existsByRuc('12345678901234', $pessoa1->id);

        $this->assertFalse($exists);
    }

    public function test_create_creates_pessoa(): void
    {
        $data = [
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
        ];

        $pessoa = $this->repo->create($data);

        $this->assertDatabaseHas('crm.pessoa', [
            'cpf_cnpj' => '12345678901',
            'nome' => $this->upper('João da Silva'),
        ]);
    }

    public function test_update_updates_pessoa(): void
    {
        $pessoa = Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'Nome Antigo',
            'cliente' => true,
        ]);

        $updated = $this->repo->update($pessoa, [
            'nome' => 'Nome Atualizado',
            'fornecedor' => true,
        ]);

        $this->assertEquals($this->upper('Nome Atualizado'), $updated->nome);
        $this->assertTrue($updated->fornecedor);
    }

    public function test_delete_soft_deletes_pessoa(): void
    {
        $pessoa = Pessoa::create([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa Para Deletar',
            'cliente' => true,
        ]);

        $this->repo->delete($pessoa);

        $this->assertSoftDeleted('crm.pessoa', [
            'id' => $pessoa->id,
        ]);
    }

    private function upper(string $value): string
    {
        return mb_strtoupper($value);
    }
}
