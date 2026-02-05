<?php

namespace Tests\Unit\Action\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\CreateLancamentoPorHistoricoAction;
use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;
use App\Models\Controladoria\Historico;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Crm\Empresa\EmpresaRepository;
use App\Repositories\Crm\Pessoa\PessoaRepository;
use DomainException;
use PHPUnit\Framework\TestCase;

class CreateLancamentoPorHistoricoActionTest extends TestCase
{
    public function test_execute_uses_historico_accounts_and_returns_formatted_payload(): void
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())
            ->method('findByUuid')
            ->with('empresa-uuid')
            ->willReturn($this->makeEmpresa('empresa-uuid'));

        $pessoaRepo = $this->createMock(PessoaRepository::class);
        $pessoaRepo->expects($this->once())
            ->method('findByUuid')
            ->with('pessoa-uuid')
            ->willReturn($this->makePessoa('pessoa-uuid'));

        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $historicoRepo->expects($this->once())
            ->method('findByUuid')
            ->with('hist-uuid')
            ->willReturn($this->makeHistorico('hist-uuid', [
                'conta_debito_uuid' => 'debito-hist',
                'conta_credito_uuid' => 'credito-hist',
            ]));

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);

        $lancamentoRepo = $this->createMock(LancamentoRepository::class);
        $lancamentoRepo->expects($this->once())
            ->method('createWithDetalhes')
            ->with(
                $this->callback(function (array $data) {
                    $this->assertSame('empresa-uuid', $data['empresa_uuid']);
                    $this->assertSame('pessoa-uuid', $data['pessoa_uuid']);
                    $this->assertSame('500.00', $data['valor']);
                    return true;
                }),
                $this->callback(function (array $detalhes) {
                    $this->assertCount(2, $detalhes);
                    $this->assertSame('hist-uuid', $detalhes[0]['historico_uuid']);
                    $this->assertSame('debito-hist', $detalhes[0]['conta_uuid']);
                    $this->assertSame(LancamentoDetalhado::TIPO_DEBITO, $detalhes[0]['tipo_lancamento_detalhado']);
                    $this->assertSame('credito-hist', $detalhes[1]['conta_uuid']);
                    $this->assertSame(LancamentoDetalhado::TIPO_CREDITO, $detalhes[1]['tipo_lancamento_detalhado']);
                    return true;
                })
            )
            ->willReturn($this->makeLancamento('hist-lanc-uuid'));

        $action = $this->makeAction($lancamentoRepo, $empresaRepo, $pessoaRepo, $historicoRepo, $planoRepo);

        $result = $action->execute([
            'empresa_uuid' => 'empresa-uuid',
            'pessoa_uuid' => 'pessoa-uuid',
            'historico_uuid' => 'hist-uuid',
            'data_lancamento' => '2025-04-10',
            'valor' => 500,
        ]);

        $this->assertSame(['data' => ['uuid' => 'hist-lanc-uuid']], $result);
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
            ->with('missing')
            ->willReturn(null);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $lancamentoRepo = $this->createMock(LancamentoRepository::class);

        $action = $this->makeAction($lancamentoRepo, $empresaRepo, $pessoaRepo, $historicoRepo, $planoRepo);

        $this->expectException(DomainException::class);
        $action->execute([
            'empresa_uuid' => 'empresa-uuid',
            'historico_uuid' => 'missing',
            'valor' => 10,
        ]);
    }

    public function test_execute_throws_exception_when_historico_lacks_accounts(): void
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
            ->with('hist-sem-contas')
            ->willReturn($this->makeHistorico('hist-sem-contas', [
                'conta_debito_uuid' => null,
                'conta_credito_uuid' => 'qualquer',
            ]));

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $lancamentoRepo = $this->createMock(LancamentoRepository::class);

        $action = $this->makeAction($lancamentoRepo, $empresaRepo, $pessoaRepo, $historicoRepo, $planoRepo);

        $this->expectException(DomainException::class);
        $action->execute([
            'empresa_uuid' => 'empresa-uuid',
            'historico_uuid' => 'hist-sem-contas',
            'valor' => 10,
        ]);
    }

    private function makeAction(
        LancamentoRepository $lancamentoRepo,
        EmpresaRepository $empresaRepo,
        PessoaRepository $pessoaRepo,
        HistoricoRepository $historicoRepo,
        PlanoDeContaRepository $planoRepo
    ): CreateLancamentoPorHistoricoAction {
        return new class($lancamentoRepo, $empresaRepo, $pessoaRepo, $historicoRepo, $planoRepo) extends CreateLancamentoPorHistoricoAction {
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
