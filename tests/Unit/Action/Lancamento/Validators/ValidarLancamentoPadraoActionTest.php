<?php

namespace Tests\Unit\Action\Lancamento\Validators;

use App\Actions\Lancamento\DTOs\LancamentoData;
use App\Actions\Lancamento\Validators\ValidarLancamentoPadraoAction;
use App\Repositories\Lancamento\LancamentoRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ValidarLancamentoPadraoActionTest extends TestCase
{
    public function test_execute_resolves_contexto_ativo_and_enriches_dto(): void
    {
        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('findProdutoServicoByUuid')
            ->with('produto-uuid')
            ->willReturn((object) [
                'codigo' => 'FRETE',
                'ativo' => true,
            ]);

        $authUser = new class
        {
            public string $uuid = 'usuario-uuid';

            public function currentAccessToken(): object
            {
                return (object) [
                    'contexto_tipo_pessoa' => 'posto',
                    'contexto_pessoa_uuid' => 'posto-uuid',
                ];
            }
        };

        $guard = $this->createMock(\Illuminate\Contracts\Auth\StatefulGuard::class);
        $guard->expects($this->exactly(2))
            ->method('user')
            ->willReturn($authUser);

        Auth::shouldReceive('guard')
            ->with('api')
            ->andReturn($guard);
        Auth::shouldReceive('user')->never();

        $empresaQuery = $this->createQueryStub((object) [
            'empresa_uuid' => 'empresa-resolvida',
            'cpf_cnpj' => '12345678000199',
        ]);

        DB::shouldReceive('table')
            ->once()
            ->with('crm.empresa as e')
            ->andReturn($empresaQuery);

        $action = new ValidarLancamentoPadraoAction($repository);

        $result = $action->execute(LancamentoData::fromArray([
            'produto_uuid' => 'produto-uuid',
            'numero_doc' => '12345',
        ]));

        $this->assertSame('usuario-uuid', $result->usuarioUuid);
        $this->assertSame('empresa-resolvida', $result->empresaUuid);
        $this->assertSame('12345678000199', $result->empresaCpfCnpj);
    }

    public function test_execute_rejects_inactive_product(): void
    {
        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('findProdutoServicoByUuid')
            ->with('produto-uuid')
            ->willReturn(null);

        $guard = $this->createMock(\Illuminate\Contracts\Auth\StatefulGuard::class);
        $guard->expects($this->once())->method('user')->willReturn($authUser = new class
        {
            public string $uuid = 'usuario-uuid';

            public function currentAccessToken(): object
            {
                return (object) [
                    'contexto_tipo_pessoa' => null,
                    'contexto_pessoa_uuid' => null,
                ];
            }
        });

        Auth::shouldReceive('guard')
            ->with('api')
            ->andReturn($guard);
        Auth::shouldReceive('user')->never();

        $action = new ValidarLancamentoPadraoAction($repository);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('O produto informado nao esta ativo.');

        $action->execute(LancamentoData::fromArray([
            'produto_uuid' => 'produto-uuid',
            'numero_doc' => '12345',
            'empresa_uuid' => 'empresa-uuid',
        ]));
    }

    private function createQueryStub(object $empresa): object
    {
        return new class($empresa)
        {
            public function __construct(private object $empresa) {}

            public function join(...$args): self
            {
                return $this;
            }

            public function where(...$args): self
            {
                return $this;
            }

            public function select(...$args): self
            {
                return $this;
            }

            public function first(): object
            {
                return $this->empresa;
            }
        };
    }
}
