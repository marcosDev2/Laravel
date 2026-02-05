<?php

namespace Tests\Unit\Action\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\CreateLancamentoPorContaAction;
use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Crm\Empresa\EmpresaRepository;
use App\Repositories\Crm\Pessoa\PessoaRepository;
use DomainException;
use PHPUnit\Framework\TestCase;

class CreateLancamentoPorContaActionTest extends TestCase
{
    public function test_execute_with_basic_payload_creates_lancamento_with_resolved_contas(): void
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())
            ->method('findByUuid')
            ->with('empresa-in')
            ->willReturn($this->makeEmpresa('empresa-resolved'));

        $pessoaRepo = $this->createMock(PessoaRepository::class);
        $pessoaRepo->expects($this->once())
            ->method('findByUuid')
            ->with('pessoa-in')
            ->willReturn($this->makePessoa('pessoa-resolved'));

        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $historicoRepo->expects($this->once())
            ->method('findByUuid')
            ->with('hist-uuid')
            ->willReturn($this->makeHistorico('hist-uuid'));

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->exactly(2))
            ->method('findByUuid')
            ->willReturnMap([
                ['debito-request', $this->makePlano('conta-debito')],
                ['credito-request', $this->makePlano('conta-credito')],
            ]);

        $lancamentoRepo = $this->createMock(LancamentoRepository::class);
        $lancamentoRepo->expects($this->once())
            ->method('createWithDetalhes')
            ->with(
                $this->callback(function (array $data) {
                    $this->assertSame('empresa-resolved', $data['empresa_uuid']);
                    $this->assertSame('pessoa-resolved', $data['pessoa_uuid']);
                    $this->assertSame('150.25', $data['valor']);
                    $this->assertSame('2025-02-01', $data['data_lancamento']);
                    $this->assertSame('NF123', $data['documento']);
                    return true;
                }),
                $this->callback(function (array $detalhes) {
                    $this->assertCount(2, $detalhes);
                    $this->assertSame('conta-debito', $detalhes[0]['conta_uuid']);
                    $this->assertSame(LancamentoDetalhado::TIPO_DEBITO, $detalhes[0]['tipo_lancamento_detalhado']);
                    $this->assertSame('150.25', $detalhes[0]['valor']);
                    $this->assertSame('conta-credito', $detalhes[1]['conta_uuid']);
                    $this->assertSame(LancamentoDetalhado::TIPO_CREDITO, $detalhes[1]['tipo_lancamento_detalhado']);
                    $this->assertSame('150.25', $detalhes[1]['valor']);
                    return true;
                })
            )
            ->willReturn($this->makeLancamento('lanc-uuid'));

        $action = $this->makeAction($lancamentoRepo, $empresaRepo, $pessoaRepo, $historicoRepo, $planoRepo);

        $result = $action->execute([
            'empresa_uuid' => 'empresa-in',
            'pessoa_uuid' => 'pessoa-in',
            'valor' => 150.25,
            'data_lancamento' => '2025-02-01',
            'documento' => 'NF123',
            'historico_uuid' => 'hist-uuid',
            'conta_debito_uuid' => 'debito-request',
            'conta_credito_uuid' => 'credito-request',
        ]);

        $this->assertSame(['data' => ['uuid' => 'lanc-uuid']], $result);
    }

    public function test_execute_with_custom_detalhes_uses_valor_total_from_payload(): void
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())
            ->method('findByUuid')
            ->with('empresa-custom')
            ->willReturn($this->makeEmpresa('empresa-custom'));

        $pessoaRepo = $this->createMock(PessoaRepository::class);
        $pessoaRepo->expects($this->never())->method($this->anything());

        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $historicoRepo->expects($this->once())
            ->method('findByUuid')
            ->with('hist-default')
            ->willReturn($this->makeHistorico('hist-default'));

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->exactly(2))
            ->method('findByUuid')
            ->willReturnMap([
                ['conta-debito-det', $this->makePlano('conta-debito-det')],
                ['conta-credito-det', $this->makePlano('conta-credito-det')],
            ]);

        $lancamentoRepo = $this->createMock(LancamentoRepository::class);
        $lancamentoRepo->expects($this->once())
            ->method('createWithDetalhes')
            ->with(
                $this->callback(function (array $data) {
                    $this->assertSame('150.00', $data['valor']);
                    return true;
                }),
                $this->callback(function (array $detalhes) {
                    $this->assertCount(2, $detalhes);
                    $this->assertSame('conta-debito-det', $detalhes[0]['conta_uuid']);
                    $this->assertSame('150.00', $detalhes[0]['valor']);
                    $this->assertSame('conta-credito-det', $detalhes[1]['conta_uuid']);
                    $this->assertSame('150.00', $detalhes[1]['valor']);
                    return true;
                })
            )
            ->willReturn($this->makeLancamento('custom-uuid'));

        $action = $this->makeAction($lancamentoRepo, $empresaRepo, $pessoaRepo, $historicoRepo, $planoRepo);

        $result = $action->execute([
            'empresa_uuid' => 'empresa-custom',
            'data_lancamento' => '2025-02-05',
            'historico_uuid' => 'hist-default',
            'detalhes' => [
                [
                    'conta_uuid' => 'conta-debito-det',
                    'tipo_lancamento_detalhado' => 'D',
                    'valor' => 150,
                ],
                [
                    'conta_uuid' => 'conta-credito-det',
                    'tipo_lancamento_detalhado' => 'C',
                    'valor' => 150,
                ],
            ],
        ]);

        $this->assertSame(['data' => ['uuid' => 'custom-uuid']], $result);
    }

    public function test_execute_throws_exception_when_historico_not_found(): void
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())
            ->method('findByUuid')
            ->with('empresa-uuid')
            ->willReturn($this->makeEmpresa('empresa-uuid'));

        $pessoaRepo = $this->createMock(PessoaRepository::class);

        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $historicoRepo->expects($this->once())
            ->method('findByUuid')
            ->with('missing-hist')
            ->willReturn(null);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $lancamentoRepo = $this->createMock(LancamentoRepository::class);

        $action = $this->makeAction($lancamentoRepo, $empresaRepo, $pessoaRepo, $historicoRepo, $planoRepo);

        $this->expectException(DomainException::class);
        $action->execute([
            'empresa_uuid' => 'empresa-uuid',
            'historico_uuid' => 'missing-hist',
            'conta_debito_uuid' => 'debito',
            'conta_credito_uuid' => 'credito',
        ]);
    }

    private function makeAction(
        LancamentoRepository $lancamentoRepo,
        EmpresaRepository $empresaRepo,
        PessoaRepository $pessoaRepo,
        HistoricoRepository $historicoRepo,
        PlanoDeContaRepository $planoRepo
    ): CreateLancamentoPorContaAction {
        return new class($lancamentoRepo, $empresaRepo, $pessoaRepo, $historicoRepo, $planoRepo) extends CreateLancamentoPorContaAction {
            protected function formatLancamento(Lancamento $lancamento): array
            {
                return ['uuid' => $lancamento->uuid];
            }
        };
    }

    private function makeLancamento(string $uuid): Lancamento
    {
        $model = new Lancamento();
        $model->uuid = $uuid;
        return $model;
    }

    private function makeEmpresa(string $uuid): Empresa
    {
        return $this->hydrateModel(Empresa::class, ['uuid' => $uuid]);
    }

    private function makePessoa(string $uuid): Pessoa
    {
        return $this->hydrateModel(Pessoa::class, ['uuid' => $uuid]);
    }

    private function makeHistorico(string $uuid, array $overrides = []): Historico
    {
        return $this->hydrateModel(Historico::class, array_merge(['uuid' => $uuid], $overrides));
    }

    private function makePlano(string $uuid, array $overrides = []): PlanoDeContas
    {
        return $this->hydrateModel(PlanoDeContas::class, array_merge(['uuid' => $uuid], $overrides));
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @param array<string, mixed> $attributes
     * @return T
     */
    private function hydrateModel(string $class, array $attributes)
    {
        $model = new $class();
        foreach ($attributes as $key => $value) {
            $model->{$key} = $value;
        }

        return $model;
    }
}
