<?php

namespace Tests\Unit\Action\Crm\Pessoa;

use App\Actions\Crm\Pessoa\CreatePessoaAction;
use App\Models\Crm\Banco;
use App\Models\Crm\Bandeira;
use App\Models\Crm\Cidade;
use App\Models\Crm\Estado;
use App\Models\Crm\GrupoEmpresarial;
use App\Models\Crm\QualificacaoSocio;
use App\Models\Crm\Rede;
use App\Models\Crm\Regiao;
use App\Models\Crm\Socio;
use App\Models\Crm\SocioVinculo;
use App\Models\Crm\Tms;
use App\Repositories\Crm\Pessoa\PessoaRepository;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Str;

class CreatePessoaActionTest extends TestCase
{
    use RefreshDatabase;

    private CreatePessoaAction $action;
    private PessoaRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = new PessoaRepository();
        $this->action = new CreatePessoaAction($this->repo);
    }

    public function test_execute_creates_pessoa_fisica(): void
    {
        $payload = [
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
            'ativo' => true,
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertEquals('João da Silva', $pessoa->nome);
        $this->assertEquals('PF', $pessoa->pf_pj);
        $this->assertTrue($pessoa->cliente);
        $this->assertDatabaseHas('pessoa.pessoa', [
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
        ]);
    }

    public function test_execute_creates_pessoa_juridica(): void
    {
        $payload = [
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa ABC Ltda',
            'fornecedor' => true,
            'ativo' => true,
            'pessoa_juridica' => [
                'nome_fantasia' => 'ABC Transportes',
                'ie' => '123456789',
                'enquadramento_fiscal' => 'Lucro Presumido',
            ],
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertEquals('Empresa ABC Ltda', $pessoa->nome);
        $this->assertEquals('PJ', $pessoa->pf_pj);
        $this->assertTrue($pessoa->fornecedor);
        $this->assertDatabaseHas('pessoa.pessoa', [
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
        ]);
        $this->assertDatabaseHas('pessoa.juridica', [
            'nome_fantasia' => 'ABC Transportes',
            'ie' => '123456789',
        ]);
    }

    public function test_execute_creates_pessoa_with_relacionamentos(): void
    {
        // Criar dados relacionados
        $grupo = GrupoEmpresarial::create([
            'uuid' => Str::uuid(),
            'nome' => 'Grupo Teste',
        ]);

        $regiao = Regiao::create([
            'uuid' => Str::uuid(),
            'nome' => 'Sudeste',
        ]);

        $payload = [
            'cpf_cnpj' => '12345678000188',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Relacionada',
            'cliente' => true,
            'ativo' => true,
            'grupo_empresarial_uuid' => $grupo->uuid,
            'regiao_uuid' => $regiao->uuid,
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertEquals($grupo->id, $pessoa->grupo_empresarial_id);
        $this->assertEquals($regiao->id, $pessoa->regiao_id);
    }

    public function test_execute_creates_pessoa_with_enderecos(): void
    {
        $estado = Estado::create([
            'uuid' => Str::uuid(),
            'nome' => 'São Paulo',
            'uf' => 'SP',
        ]);

        $cidade = Cidade::create([
            'uuid' => Str::uuid(),
            'nome' => 'São Paulo',
            'estado_id' => $estado->id,
        ]);

        $payload = [
            'cpf_cnpj' => '12345678902',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa com Endereço',
            'cliente' => true,
            'ativo' => true,
            'enderecos' => [
                [
                    'tipo' => 'residencial',
                    'logradouro' => 'Rua das Flores',
                    'numero' => '123',
                    'bairro' => 'Centro',
                    'cidade_uuid' => $cidade->uuid,
                    'cep' => '01234-567',
                ],
            ],
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertDatabaseHas('pessoa.endereco', [
            'tipo' => 'residencial',
            'logradouro' => 'Rua das Flores',
            'numero' => '123',
        ]);
    }

    public function test_execute_creates_pessoa_with_telefones(): void
    {
        $payload = [
            'cpf_cnpj' => '12345678903',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa com Telefone',
            'cliente' => true,
            'ativo' => true,
            'telefones' => [
                [
                    'tipo' => 'celular',
                    'telefone' => '(11) 99999-8888',
                ],
            ],
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertDatabaseHas('pessoa.telefone', [
            'tipo' => 'celular',
            'telefone' => '(11) 99999-8888',
        ]);
    }

    public function test_execute_creates_pessoa_with_emails(): void
    {
        $payload = [
            'cpf_cnpj' => '12345678904',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa com Email',
            'cliente' => true,
            'ativo' => true,
            'emails' => [
                [
                    'tipo' => 'principal',
                    'email' => 'teste@email.com',
                ],
            ],
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertDatabaseHas('pessoa.email', [
            'tipo' => 'principal',
            'email' => 'teste@email.com',
        ]);
    }

    public function test_execute_creates_pessoa_with_dados_bancarios(): void
    {
        // Criar banco
        $banco = Banco::create([
            'uuid' => Str::uuid(),
            'codigo' => '001',
            'nome' => 'Banco do Brasil',
        ]);

        $payload = [
            'cpf_cnpj' => '12345678905',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa com Conta',
            'cliente' => true,
            'ativo' => true,
            'dados_bancarios' => [
                [
                    'banco_uuid' => $banco->uuid,
                    'agencia' => '1234',
                    'conta' => '56789-0',
                    'tipo_conta' => 'corrente',
                    'principal' => true,
                ],
            ],
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertDatabaseHas('pessoa.dado_bancario', [
            'agencia' => '1234',
            'conta' => '56789-0',
            'tipo_conta' => 'corrente',
        ]);
    }

    public function test_execute_creates_pessoa_transportadora(): void
    {
        // Criar TMS
        $tms = Tms::create([
            'uuid' => Str::uuid(),
            'nome' => 'TMS Teste',
        ]);

        $payload = [
            'cpf_cnpj' => '12345678000177',
            'pf_pj' => 'PJ',
            'nome' => 'Transportadora Teste',
            'transportadora' => true,
            'ativo' => true,
            'pessoa_transportadora' => [
                'tms_uuid' => $tms->uuid,
                'rntrc' => '12345678',
                'separar_fatura' => true,
            ],
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertDatabaseHas('pessoa.transportadora', [
            'rntrc' => '12345678',
            'separar_fatura' => true,
        ]);
    }

    public function test_execute_creates_pessoa_posto(): void
    {
        // Criar bandeira e rede
        $bandeira = Bandeira::create([
            'uuid' => Str::uuid(),
            'nome' => 'Bandeira Teste',
        ]);

        $rede = Rede::create([
            'uuid' => Str::uuid(),
            'nome' => 'Rede Teste',
        ]);

        $payload = [
            'cpf_cnpj' => '12345678000166',
            'pf_pj' => 'PJ',
            'nome' => 'Posto Teste',
            'posto' => true,
            'ativo' => true,
            'pessoa_posto' => [
                'bandeira_uuid' => $bandeira->uuid,
                'rede_uuid' => $rede->uuid,
            ],
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertDatabaseHas('pessoa.posto', [
            'bandeira_id' => $bandeira->id,
            'rede_id' => $rede->id,
        ]);
    }

    public function test_execute_creates_pessoa_motorista(): void
    {
        $payload = [
            'cpf_cnpj' => '12345678906',
            'pf_pj' => 'PF',
            'nome' => 'Motorista Teste',
            'motorista' => true,
            'ativo' => true,
            'pessoa_motorista' => [
                'cnh' => '123456789',
                'cnh_validade' => '2025-12-31',
            ],
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertDatabaseHas('pessoa.motorista', [
            'cnh' => '123456789',
        ]);
    }

    public function test_execute_creates_pessoa_socio(): void
    {
        $payload = [
            'cpf_cnpj' => '12345678907',
            'pf_pj' => 'PF',
            'nome' => 'Sócio Teste',
            'socio' => true,
            'ativo' => true,
            'pessoa_socio' => [
                // pessoa_socio agora é apenas para especialização
            ],
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertTrue($pessoa->socio);
        $this->assertDatabaseHas('pessoa.socio', [
            'pessoa_id' => $pessoa->id,
        ]);
    }

    public function test_execute_creates_pessoa_juridica_with_vinculos_socios(): void
    {
        // Criar pessoa que será sócia
        $socioPessoa = $this->action->execute([
            'cpf_cnpj' => '12345678908',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa Sócia',
            'socio' => true,
            'ativo' => true,
        ]);

        // Criar qualificação
        $qualificacao = QualificacaoSocio::create([
            'uuid' => Str::uuid(),
            'codigo' => '49',
            'nome' => 'Sócio-Administrador',
        ]);

        $payload = [
            'cpf_cnpj' => '12345678000155',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa com Sócios',
            'cliente' => true,
            'ativo' => true,
            'vinculos_socios' => [
                [
                    'pessoa_uuid' => $socioPessoa->uuid,
                    'qualificacao_socio_uuid' => $qualificacao->uuid,
                    'cota' => 100.00,
                ],
            ],
        ];

        $pessoa = $this->action->execute($payload);

        $this->assertDatabaseHas('pessoa.socio_vinculo', [
            'pessoa_juridica_id' => $pessoa->id,
            'pessoa_socio_id' => $socioPessoa->id,
            'qualificacao_socio_id' => $qualificacao->id,
            'cota' => 100.00,
        ]);

        // Verificar que a pessoa sócia tem a especialização
        $this->assertDatabaseHas('pessoa.socio', [
            'pessoa_id' => $socioPessoa->id,
        ]);
    }

    public function test_execute_throws_exception_when_cpf_cnpj_already_exists(): void
    {
        // Criar pessoa primeiro
        $this->action->execute([
            'cpf_cnpj' => '12345678909',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa Existente',
            'cliente' => true,
            'ativo' => true,
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Já existe uma pessoa com este CPF/CNPJ.');

        $this->action->execute([
            'cpf_cnpj' => '12345678909',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa Duplicada',
            'cliente' => true,
            'ativo' => true,
        ]);
    }

    public function test_execute_throws_exception_when_ruc_already_exists(): void
    {
        // Criar pessoa internacional primeiro
        $this->action->execute([
            'internacional' => true,
            'ruc' => '12345678901234',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Internacional',
            'fornecedor' => true,
            'ativo' => true,
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Já existe uma pessoa com este RUC.');

        $this->action->execute([
            'internacional' => true,
            'ruc' => '12345678901234',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Duplicada',
            'fornecedor' => true,
            'ativo' => true,
        ]);
    }
}