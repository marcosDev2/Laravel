<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\CreatePrevisaoDespesaAction;
use App\Models\Auth\PersonalAccessToken;
use App\Models\Crm\Empresa;
use App\Repositories\Controladoria\Financeiro\PrevisaoDespesaRepository;
use App\Repositories\Crm\EmpresaRepository;
use Illuminate\Support\Facades\Auth;
use Mockery;
use Tests\TestCase;

class CreatePrevisaoDespesaActionTest extends TestCase
{
    public function test_resolve_empresa_uuid_uses_active_context_when_payload_does_not_inform_company(): void
    {
        $empresa = new Empresa();
        $empresa->uuid = '8a1b8603-1fcb-4547-a11d-b07458af38fe';
        $empresa->pessoa_uuid = 'de51645c-a781-4cc9-a0ef-c483430fbbd5';

        $token = new PersonalAccessToken();
        $token->forceFill([
            'contexto_pessoa_uuid' => $empresa->pessoa_uuid,
        ]);

        $user = new class ($token)
        {
            public function __construct(
                private readonly PersonalAccessToken $token,
            ) {
            }

            public function currentAccessToken(): PersonalAccessToken
            {
                return $this->token;
            }
        };

        Auth::shouldReceive('user')
            ->once()
            ->andReturn($user);

        $repository = Mockery::mock(PrevisaoDespesaRepository::class);
        $empresaRepository = Mockery::mock(EmpresaRepository::class);
        $empresaRepository->shouldReceive('findByPessoaUuid')
            ->once()
            ->with($empresa->pessoa_uuid)
            ->andReturn($empresa);

        $action = new class ($repository, $empresaRepository) extends CreatePrevisaoDespesaAction
        {
            public function resolveEmpresaUuidForTest(array $data): string
            {
                return $this->resolveEmpresaUuid($data);
            }
        };

        $empresaUuid = $action->resolveEmpresaUuidForTest([
            'pessoa_uuid' => '4ee4e1d0-1338-445a-a824-df56d4ff7c91',
        ]);

        $this->assertSame($empresa->uuid, $empresaUuid);
    }

    public function test_resolve_empresa_uuid_prefers_payload_company_when_informed(): void
    {
        $empresa = new Empresa();
        $empresa->uuid = 'ca7f9592-903e-4af2-bc52-5b8f524e83b3';

        Auth::shouldReceive('user')->never();

        $repository = Mockery::mock(PrevisaoDespesaRepository::class);
        $empresaRepository = Mockery::mock(EmpresaRepository::class);
        $empresaRepository->shouldReceive('findByUuid')
            ->once()
            ->with($empresa->uuid)
            ->andReturn($empresa);
        $empresaRepository->shouldReceive('findByPessoaUuid')->never();

        $action = new class ($repository, $empresaRepository) extends CreatePrevisaoDespesaAction
        {
            public function resolveEmpresaUuidForTest(array $data): string
            {
                return $this->resolveEmpresaUuid($data);
            }
        };

        $empresaUuid = $action->resolveEmpresaUuidForTest([
            'empresa_uuid' => $empresa->uuid,
        ]);

        $this->assertSame($empresa->uuid, $empresaUuid);
    }
}
