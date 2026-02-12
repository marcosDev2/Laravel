<?php

namespace Tests\Unit\Action\Crm\Pessoa;

use App\Actions\Crm\Pessoa\CreatePessoaAction;
use App\Actions\Crm\Pessoa\VincularSocioAction;
use App\Models\Crm\QualificacaoSocio;
use App\Models\Crm\Socio;
use App\Models\Crm\SocioVinculo;
use App\Repositories\Crm\PessoaRepository;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Str;

class VincularSocioActionTest extends TestCase
{
    use RefreshDatabase;

    private VincularSocioAction $action;
    private CreatePessoaAction $createAction;
    private PessoaRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = app(PessoaRepository::class);
        $this->action = app(VincularSocioAction::class);
        $this->createAction = app(CreatePessoaAction::class);
    }

    public function test_execute_vincula_socio_a_pessoa_juridica(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa ABC Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        // Criar pessoa que será sócia
        $socioPessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João Sócio',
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
            'pessoa_uuid' => $socioPessoa->uuid,
            'qualificacao_socio_uuid' => $qualificacao->uuid,
            'cota' => 100.00,
        ];

        $vinculo = $this->action->execute($pj->uuid, $payload);

        $this->assertEquals($pj->uuid, $vinculo->pessoa_juridica_uuid);
        $this->assertEquals($socioPessoa->uuid, $vinculo->pessoa_socio_uuid);
        $this->assertEquals($qualificacao->uuid, $vinculo->qualificacao_socio_uuid);
        $this->assertEquals(100.00, $vinculo->cota);

        // Verificar que a pessoa sócia tem a especialização
        $this->assertDatabaseHas('crm.socio', [
            'pessoa_uuid' => $socioPessoa->uuid,
        ]);

        // Verificar que o flag socio está true
        $socioPessoa->refresh();
        $this->assertTrue($socioPessoa->socio);
    }

    public function test_execute_vincula_socio_sem_qualificacao(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000188',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa XYZ Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        // Criar pessoa que será sócia
        $socioPessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678902',
            'pf_pj' => 'PF',
            'nome' => 'Maria Sócia',
            'socio' => true,
            'ativo' => true,
        ]);

        $payload = [
            'pessoa_uuid' => $socioPessoa->uuid,
            'cota' => 50.00,
        ];

        $vinculo = $this->action->execute($pj->uuid, $payload);

        $this->assertEquals($pj->uuid, $vinculo->pessoa_juridica_uuid);
        $this->assertEquals($socioPessoa->uuid, $vinculo->pessoa_socio_uuid);
        $this->assertNull($vinculo->qualificacao_socio_uuid);
        $this->assertEquals(50.00, $vinculo->cota);
    }

    public function test_execute_vincula_socio_sem_cota(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000177',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa DEF Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        // Criar pessoa que será sócia
        $socioPessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678903',
            'pf_pj' => 'PF',
            'nome' => 'Pedro Sócio',
            'socio' => true,
            'ativo' => true,
        ]);

        $payload = [
            'pessoa_uuid' => $socioPessoa->uuid,
        ];

        $vinculo = $this->action->execute($pj->uuid, $payload);

        $this->assertEquals($pj->uuid, $vinculo->pessoa_juridica_uuid);
        $this->assertEquals($socioPessoa->uuid, $vinculo->pessoa_socio_uuid);
        $this->assertNull($vinculo->cota);
    }

    public function test_execute_throws_exception_when_pessoa_juridica_not_found(): void
    {
        $this->expectException(DomainException::class);

        $payload = [
            'pessoa_uuid' => Str::uuid(),
        ];

        $this->action->execute('550e8400-e29b-41d4-a716-446655440000', $payload);
    }

    public function test_execute_throws_exception_when_pessoa_juridica_is_pf(): void
    {
        // Criar PF
        $pf = $this->createAction->execute([
            'cpf_cnpj' => '12345678904',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa Física',
            'cliente' => true,
            'ativo' => true,
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Somente pessoas jurídicas podem ter sócios vinculados.');

        $payload = [
            'pessoa_uuid' => Str::uuid(),
        ];

        $this->action->execute($pf->uuid, $payload);
    }

    public function test_execute_throws_exception_when_pessoa_socio_not_found(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000166',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa GHI Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        $this->expectException(DomainException::class);

        $payload = [
            'pessoa_uuid' => '550e8400-e29b-41d4-a716-446655440001',
        ];

        $this->action->execute($pj->uuid, $payload);
    }

    public function test_execute_flags_pessoa_as_socio_when_needed(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000155',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa JKL Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        // Criar pessoa que NÃO é sócia
        $naoSocio = $this->createAction->execute([
            'cpf_cnpj' => '12345678905',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa Não Sócia',
            'cliente' => true,
            'ativo' => true,
        ]);

        $payload = [
            'pessoa_uuid' => $naoSocio->uuid,
            'cota' => 30.0,
        ];

        $vinculo = $this->action->execute($pj->uuid, $payload);

        $naoSocio->refresh();

        $this->assertTrue($naoSocio->socio);
        $this->assertDatabaseHas('crm.socio', [
            'pessoa_uuid' => $naoSocio->uuid,
        ]);
        $this->assertEquals(Str::upper($naoSocio->uuid), $vinculo->pessoa_socio_uuid);
    }

    public function test_execute_throws_exception_when_vinculo_already_exists(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000144',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa MNO Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        // Criar pessoa sócia
        $socioPessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678906',
            'pf_pj' => 'PF',
            'nome' => 'Ana Sócia',
            'socio' => true,
            'ativo' => true,
        ]);

        // Criar primeiro vínculo
        $payload = [
            'pessoa_uuid' => $socioPessoa->uuid,
            'cota' => 100.00,
        ];

        $this->action->execute($pj->uuid, $payload);

        // Tentar criar vínculo duplicado
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Esta pessoa já é sócia desta pessoa jurídica.');

        $this->action->execute($pj->uuid, $payload);
    }

    public function test_update_atualiza_vinculo_socio(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000133',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa PQR Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        // Criar pessoa sócia
        $socioPessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678907',
            'pf_pj' => 'PF',
            'nome' => 'Carlos Sócio',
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

        // Criar vínculo inicial
        $vinculo = $this->action->execute($pj->uuid, [
            'pessoa_uuid' => $socioPessoa->uuid,
            'qualificacao_socio_uuid' => $qualificacao1->uuid,
            'cota' => 50.00,
        ]);

        // Atualizar vínculo
        $updatedVinculo = $this->action->update($pj->uuid, $vinculo->uuid, [
            'qualificacao_socio_uuid' => $qualificacao2->uuid,
            'cota' => 75.00,
        ]);

        $this->assertEquals(Str::upper($qualificacao2->uuid), $updatedVinculo->qualificacao_socio_uuid);
        $this->assertEquals(75.00, $updatedVinculo->cota);
    }

    public function test_update_remove_qualificacao(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000122',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa STU Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        // Criar pessoa sócia
        $socioPessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678908',
            'pf_pj' => 'PF',
            'nome' => 'Diana Sócia',
            'socio' => true,
            'ativo' => true,
        ]);

        // Criar qualificação
        $qualificacao = QualificacaoSocio::create([
            'uuid' => Str::uuid(),
            'codigo' => '49',
            'nome' => 'Sócio-Administrador',
        ]);

        // Criar vínculo com qualificação
        $vinculo = $this->action->execute($pj->uuid, [
            'pessoa_uuid' => $socioPessoa->uuid,
            'qualificacao_socio_uuid' => $qualificacao->uuid,
            'cota' => 100.00,
        ]);

        // Remover qualificação
        $updatedVinculo = $this->action->update($pj->uuid, $vinculo->uuid, [
            'qualificacao_socio_uuid' => null,
        ]);

        $this->assertNull($updatedVinculo->qualificacao_socio_id);
    }

    public function test_desvincular_remove_vinculo(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000111',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa VWX Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        // Criar pessoa sócia
        $socioPessoa = $this->createAction->execute([
            'cpf_cnpj' => '12345678909',
            'pf_pj' => 'PF',
            'nome' => 'Eduardo Sócio',
            'socio' => true,
            'ativo' => true,
        ]);

        // Criar vínculo
        $vinculo = $this->action->execute($pj->uuid, [
            'pessoa_uuid' => $socioPessoa->uuid,
            'cota' => 100.00,
        ]);

        // Desvincular
        $this->action->desvincular($pj->uuid, $vinculo->uuid);

        $this->assertDatabaseMissing('crm.socio_vinculo', [
            'id' => $vinculo->id,
        ]);
    }

    public function test_update_throws_exception_when_vinculo_not_found(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000100',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa YZ Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        $this->expectException(DomainException::class);

        $this->action->update($pj->uuid, '550e8400-e29b-41d4-a716-446655440002', [
            'cota' => 50.00,
        ]);
    }

    public function test_desvincular_throws_exception_when_vinculo_not_found(): void
    {
        // Criar PJ
        $pj = $this->createAction->execute([
            'cpf_cnpj' => '12345678000099',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa ABC2 Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        $this->expectException(DomainException::class);

        $this->action->desvincular($pj->uuid, '550e8400-e29b-41d4-a716-446655440003');
    }
}