<?php

namespace Tests\Unit\Action\Crm\Pessoa;

use App\Actions\Crm\Pessoa\CreatePessoaAction;
use App\Actions\Crm\Pessoa\UpdatePessoaAction;
use App\Models\Crm\Banco;
use App\Models\Crm\Bandeira;
use App\Models\Crm\Cidade;
use App\Models\Crm\GrupoEmpresarial;
use App\Models\Crm\QualificacaoSocio;
use App\Models\Crm\Rede;
use App\Models\Crm\Regiao;
use App\Models\Crm\Estado;
use App\Models\Crm\Socio;
use App\Models\Crm\SocioVinculo;
use App\Models\Crm\Tms;
use App\Repositories\Crm\Pessoa\PessoaRepository;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Str;

class UpdatePessoaActionTest extends TestCase
{
    use RefreshDatabase;

    private UpdatePessoaAction $action;
    private CreatePessoaAction $createAction;
    private PessoaRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = new PessoaRepository();
        $this->action = new UpdatePessoaAction($this->repo);
        $this->createAction = new CreatePessoaAction($this->repo);
    }

    public function test_execute_updates_pessoa_basica(): void
    {
        // Criar pessoa
        $pessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'Nome Antigo',
            'cliente' => true,
            'ativo' => true,
        ]);

        $payload = [
            'nome' => 'Nome Atualizado',
            'cliente' => true,
            'fornecedor' => true,
            'ativo' => true,
        ];

        $updatedPessoa = $this->action->execute($pessoa->uuid, $payload);

        $this->assertEquals('Nome Atualizado', $updatedPessoa->nome);
        $this->assertTrue($updatedPessoa->cliente);
        $this->assertTrue($updatedPessoa->fornecedor);
    }

    public function test_execute_updates_pessoa_juridica(): void
    {
        // Criar PJ
        $pessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Antiga',
            'cliente' => true,
            'ativo' => true,
            'pessoa_juridica' => [
                'nome_fantasia' => 'Fantasia Antiga',
                'ie' => '123456789',
            ],
        ]);

        $payload = [
            'nome' => 'Empresa Atualizada',
            'pessoa_juridica' => [
                'nome_fantasia' => 'Fantasia Nova',
                'ie' => '987654321',
                'enquadramento_fiscal' => 'Lucro Real',
            ],
        ];

        $updatedPessoa = $this->action->execute($pessoa->uuid, $payload);

        $this->assertEquals('Empresa Atualizada', $updatedPessoa->nome);
        $this->assertEquals('Fantasia Nova', $updatedPessoa->juridica->nome_fantasia);
        $this->assertEquals('987654321', $updatedPessoa->juridica->ie);
        $this->assertEquals('Lucro Real', $updatedPessoa->juridica->enquadramento_fiscal);
    }

    public function test_execute_updates_relacionamentos(): void
    {
        // Criar pessoa
        $pessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678902',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa Sem Relacionamentos',
            'cliente' => true,
            'ativo' => true,
        ]);

        // Criar relacionamentos
        $grupo = GrupoEmpresarial::create([
            'uuid' => Str::uuid(),
            'nome' => 'Novo Grupo',
        ]);

        $regiao = Regiao::create([
            'uuid' => Str::uuid(),
            'nome' => 'Nova Região',
        ]);

        $payload = [
            'grupo_empresarial_uuid' => $grupo->uuid,
            'regiao_uuid' => $regiao->uuid,
        ];

        $updatedPessoa = $this->action->execute($pessoa->uuid, $payload);

        $this->assertEquals($grupo->id, $updatedPessoa->grupo_empresarial_id);
        $this->assertEquals($regiao->id, $updatedPessoa->regiao_id);
    }

    public function test_execute_updates_enderecos(): void
    {
        // Criar pessoa com endereço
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

        $pessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678903',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa com Endereço',
            'cliente' => true,
            'ativo' => true,
            'enderecos' => [
                [
                    'tipo' => 'residencial',
                    'logradouro' => 'Rua Velha',
                    'numero' => '123',
                    'cidade_uuid' => $cidade->uuid,
                ],
            ],
        ]);

        $enderecoUuid = $pessoa->enderecos->first()->uuid;

        // Atualizar endereços
        $payload = [
            'enderecos' => [
                [
                    'tipo' => 'comercial',
                    'logradouro' => 'Rua Nova',
                    'numero' => '456',
                    'cidade_uuid' => $cidade->uuid,
                    'cep' => '01234-567',
                    'uuid' => $enderecoUuid,
                ],
            ],
        ];

        $updatedPessoa = $this->action->execute($pessoa->uuid, $payload);

        $this->assertDatabaseHas('pessoa.endereco', [
            'tipo' => 'comercial',
            'logradouro' => 'Rua Nova',
            'numero' => '456',
        ]);
        $this->assertDatabaseMissing('pessoa.endereco', [
            'logradouro' => 'Rua Velha',
        ]);
    }

    public function test_execute_updates_telefones(): void
    {
        // Criar pessoa com telefone
        $pessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678904',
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
        ]);

        $telefoneUuid = $pessoa->telefones->first()->uuid;

        // Atualizar telefones
        $payload = [
            'telefones' => [
                [
                    'tipo' => 'comercial',
                    'telefone' => '(11) 3333-4444',
                    'uuid' => $telefoneUuid,
                ],
                [
                    'tipo' => 'celular',
                    'telefone' => '(11) 99999-9999',
                ],
            ],
        ];

        $updatedPessoa = $this->action->execute($pessoa->uuid, $payload);

        $this->assertDatabaseHas('pessoa.telefone', [
            'tipo' => 'comercial',
            'telefone' => '(11) 3333-4444',
        ]);
        $this->assertDatabaseHas('pessoa.telefone', [
            'tipo' => 'celular',
            'telefone' => '(11) 99999-9999',
        ]);
        $this->assertDatabaseMissing('pessoa.telefone', [
            'telefone' => '(11) 99999-8888',
        ]);
    }

    public function test_execute_updates_emails(): void
    {
        // Criar pessoa com email
        $pessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678905',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa com Email',
            'cliente' => true,
            'ativo' => true,
            'emails' => [
                [
                    'tipo' => 'principal',
                    'email' => 'antigo@email.com',
                ],
            ],
        ]);

        $emailUuid = $pessoa->emails->first()->uuid;

        // Atualizar emails
        $payload = [
            'emails' => [
                [
                    'tipo' => 'principal',
                    'email' => 'novo@email.com',
                    'uuid' => $emailUuid,
                ],
                [
                    'tipo' => 'secundario',
                    'email' => 'secundario@email.com',
                ],
            ],
        ];

        $updatedPessoa = $this->action->execute($pessoa->uuid, $payload);

        $this->assertDatabaseHas('pessoa.email', [
            'tipo' => 'principal',
            'email' => 'novo@email.com',
        ]);
        $this->assertDatabaseHas('pessoa.email', [
            'tipo' => 'secundario',
            'email' => 'secundario@email.com',
        ]);
        $this->assertDatabaseMissing('pessoa.email', [
            'email' => 'antigo@email.com',
        ]);
    }

    public function test_execute_updates_dados_bancarios(): void
    {
        // Criar banco
        $banco = Banco::create([
            'uuid' => Str::uuid(),
            'codigo' => '001',
            'nome' => 'Banco do Brasil',
        ]);

        // Criar pessoa com dados bancários
        $pessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678906',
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
        ]);

        $dadoBancarioUuid = $pessoa->dadosBancarios->first()->uuid;

        // Atualizar dados bancários
        $payload = [
            'dados_bancarios' => [
                [
                    'banco_uuid' => $banco->uuid,
                    'agencia' => '5678',
                    'conta' => '12345-6',
                    'tipo_conta' => 'poupanca',
                    'principal' => true,
                    'uuid' => $dadoBancarioUuid,
                ],
            ],
        ];

        $updatedPessoa = $this->action->execute($pessoa->uuid, $payload);

        $this->assertDatabaseHas('pessoa.dado_bancario', [
            'agencia' => '5678',
            'conta' => '12345-6',
            'tipo_conta' => 'poupanca',
        ]);
        $this->assertDatabaseMissing('pessoa.dado_bancario', [
            'agencia' => '1234',
        ]);
    }

    public function test_execute_updates_pessoa_transportadora(): void
    {
        // Criar TMS
        $tms = Tms::create([
            'uuid' => Str::uuid(),
            'nome' => 'TMS Atualizado',
        ]);

        // Criar pessoa transportadora
        $pessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678000177',
            'pf_pj' => 'PJ',
            'nome' => 'Transportadora Antiga',
            'transportadora' => true,
            'ativo' => true,
            'pessoa_transportadora' => [
                'rntrc' => '12345678',
                'separar_fatura' => true,
            ],
        ]);

        $payload = [
            'pessoa_transportadora' => [
                'tms_uuid' => $tms->uuid,
                'rntrc' => '87654321',
                'separar_fatura' => false,
                'enviar_protocolo' => true,
            ],
        ];

        $updatedPessoa = $this->action->execute($pessoa->uuid, $payload);

        $this->assertDatabaseHas('pessoa.transportadora', [
            'pessoa_id' => $pessoa->id,
            'rntrc' => '87654321',
            'separar_fatura' => false,
            'enviar_protocolo' => true,
        ]);
    }

    public function test_execute_updates_pessoa_posto(): void
    {
        // Criar bandeira e rede
        $bandeira = Bandeira::create([
            'uuid' => Str::uuid(),
            'nome' => 'Nova Bandeira',
        ]);

        $rede = Rede::create([
            'uuid' => Str::uuid(),
            'nome' => 'Nova Rede',
        ]);

        // Criar pessoa posto
        $pessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678000166',
            'pf_pj' => 'PJ',
            'nome' => 'Posto Antigo',
            'posto' => true,
            'ativo' => true,
            'pessoa_posto' => [
                'bandeira_uuid' => Bandeira::create(['uuid' => Str::uuid(), 'nome' => 'Bandeira Velha'])->uuid,
                'rede_uuid' => Rede::create(['uuid' => Str::uuid(), 'nome' => 'Rede Velha'])->uuid,
            ],
        ]);

        $payload = [
            'pessoa_posto' => [
                'bandeira_uuid' => $bandeira->uuid,
                'rede_uuid' => $rede->uuid,
            ],
        ];

        $updatedPessoa = $this->action->execute($pessoa->uuid, $payload);

        $this->assertDatabaseHas('pessoa.posto', [
            'pessoa_id' => $pessoa->id,
            'bandeira_id' => $bandeira->id,
            'rede_id' => $rede->id,
        ]);
    }

    public function test_execute_updates_pessoa_motorista(): void
    {
        // Criar pessoa motorista
        $pessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678907',
            'pf_pj' => 'PF',
            'nome' => 'Motorista Antigo',
            'motorista' => true,
            'ativo' => true,
            'pessoa_motorista' => [
                'cnh' => '123456789',
                'cnh_validade' => '2025-12-31',
            ],
        ]);

        $payload = [
            'pessoa_motorista' => [
                'cnh' => '987654321',
                'cnh_validade' => '2026-12-31',
                'toxicologico_validade' => '2026-06-30',
            ],
        ];

        $updatedPessoa = $this->action->execute($pessoa->uuid, $payload);

        $this->assertDatabaseHas('pessoa.motorista', [
            'pessoa_id' => $pessoa->id,
            'cnh' => '987654321',
            'cnh_validade' => '2026-12-31',
            'toxicologico_validade' => '2026-06-30',
        ]);
    }

    public function test_execute_updates_pessoa_socio(): void
    {
        // Criar pessoa sócio
        $pessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678908',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa Sócia',
            'socio' => true,
            'ativo' => true,
        ]);

        $payload = [
            'pessoa_socio' => [
                // pessoa_socio agora é apenas para especialização
            ],
        ];

        $updatedPessoa = $this->action->execute($pessoa->uuid, $payload);

        $this->assertDatabaseHas('pessoa.socio', [
            'pessoa_id' => $pessoa->id,
        ]);
    }

    public function test_execute_updates_vinculos_socios(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000155',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa com Sócios',
            'cliente' => true,
            'ativo' => true,
        ]);

        // Criar pessoas sócias
        $socio1 = $this->createAction->execute([
            'cpf_cnpj' => '12345678909',
            'pf_pj' => 'PF',
            'nome' => 'Sócio 1',
            'socio' => true,
            'ativo' => true,
        ]);

        $socio2 = $this->createAction->execute([
            'cpf_cnpj' => '12345678910',
            'pf_pj' => 'PF',
            'nome' => 'Sócio 2',
            'socio' => true,
            'ativo' => true,
        ]);

        // Criar qualificações
        $qualificacao1 = QualificacaoSocio::create([
            'uuid' => Str::uuid(),
            'codigo' => '49',
            'nome' => 'Sócio-Administrador',
        ]);

        $qualificacao2 = QualificacaoSocio::create([
            'uuid' => Str::uuid(),
            'codigo' => '22',
            'nome' => 'Sócio',
        ]);

        // Atualizar PJ com vínculos de sócios
        $payload = [
            'vinculos_socios' => [
                [
                    'pessoa_uuid' => $socio1->uuid,
                    'qualificacao_socio_uuid' => $qualificacao1->uuid,
                    'cota' => 60.00,
                ],
                [
                    'pessoa_uuid' => $socio2->uuid,
                    'qualificacao_socio_uuid' => $qualificacao2->uuid,
                    'cota' => 40.00,
                ],
            ],
        ];

        $updatedPessoa = $this->action->execute($pj->uuid, $payload);

        $this->assertDatabaseHas('pessoa.socio_vinculo', [
            'pessoa_juridica_id' => $pj->id,
            'pessoa_socio_id' => $socio1->id,
            'qualificacao_socio_id' => $qualificacao1->id,
            'cota' => 60.00,
        ]);

        $this->assertDatabaseHas('pessoa.socio_vinculo', [
            'pessoa_juridica_id' => $pj->id,
            'pessoa_socio_id' => $socio2->id,
            'qualificacao_socio_id' => $qualificacao2->id,
            'cota' => 40.00,
        ]);
    }

    public function test_execute_throws_exception_when_pessoa_not_found(): void
    {
        $this->expectException(DomainException::class);

        $this->action->execute((string) Str::uuid(), ['nome' => 'Teste']);
    }
}