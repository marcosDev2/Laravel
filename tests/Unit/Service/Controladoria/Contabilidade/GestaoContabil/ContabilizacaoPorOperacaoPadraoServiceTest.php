<?php

namespace Tests\Unit\Service\Controladoria\Contabilidade\GestaoContabil;

use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\OperacaoPadraoEmpresa;
use App\Models\Crm\Empresa;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\OperacaoPadraoEmpresaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Repositories\Crm\PessoaRepository;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorOperacaoPadraoService;
use DomainException;
use PHPUnit\Framework\TestCase;

class ContabilizacaoPorOperacaoPadraoServiceTest extends TestCase
{
    public function test_contabilizar_uses_preset_when_override_not_sent(): void
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())
            ->method('getByPessoaUuid')
            ->with('empresa-1')
            ->willReturn($this->hydrateModel(Empresa::class, ['uuid' => 'empresa-1', 'pessoa_uuid' => 'empresa-1']));

        $pessoaRepo = $this->createMock(PessoaRepository::class);
        $pessoaRepo->expects($this->never())->method($this->anything());

        $vinculo = $this->hydrateModel(OperacaoPadraoEmpresa::class, [
            'historico_uuid' => 'hist-preset',
            'historico_conta_debito_uuid' => 'conta-debito-preset',
            'historico_conta_credito_uuid' => 'conta-credito-preset',
        ]);

        $vinculoRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $vinculoRepo->expects($this->once())
            ->method('findAtivoByOperacaoAndEmpresa')
            ->with('op-1', 'empresa-1')
            ->willReturn($vinculo);

        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $historicoRepo->expects($this->never())->method('findByUuid');

        $lancamentoRepo = $this->createMock(LancamentoRepository::class);
        $lancamentoRepo->expects($this->once())
            ->method('createWithDetalhes')
            ->with(
                $this->callback(function (array $lancamentoData) {
                    $this->assertSame('empresa-1', $lancamentoData['empresa_uuid']);
                    $this->assertSame('125.50', $lancamentoData['valor']);
                    return true;
                }),
                $this->callback(function (array $detalhes) {
                    $this->assertCount(2, $detalhes);
                    $this->assertSame('hist-preset', $detalhes[0]['historico_uuid']);
                    $this->assertSame('conta-debito-preset', $detalhes[0]['conta_uuid']);
                    $this->assertSame(LancamentoDetalhado::TIPO_DEBITO, $detalhes[0]['tipo_lancamento_detalhado']);
                    $this->assertSame('conta-credito-preset', $detalhes[1]['conta_uuid']);
                    $this->assertSame(LancamentoDetalhado::TIPO_CREDITO, $detalhes[1]['tipo_lancamento_detalhado']);
                    return true;
                })
            )
            ->willReturn($this->hydrateModel(Lancamento::class, ['uuid' => 'lanc-1']));

        $service = new ContabilizacaoPorOperacaoPadraoService(
            $lancamentoRepo,
            $vinculoRepo,
            $historicoRepo,
            $empresaRepo,
            $pessoaRepo,
        );

        $result = $service->contabilizar([
            'uuid_pessoa' => 'empresa-1',
            'operacao_padrao_uuid' => 'op-1',
            'valor' => 125.50,
            'data_lancamento' => '2026-02-19',
        ]);

        $this->assertSame('lanc-1', $result->uuid);
    }

    public function test_contabilizar_uses_override_historico_when_sent(): void
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->method('getByPessoaUuid')
            ->with('empresa-2')
            ->willReturn($this->hydrateModel(Empresa::class, ['uuid' => 'empresa-2', 'pessoa_uuid' => 'empresa-2']));

        $pessoaRepo = $this->createMock(PessoaRepository::class);

        $vinculo = $this->hydrateModel(OperacaoPadraoEmpresa::class, [
            'historico_uuid' => 'hist-preset',
            'historico_conta_debito_uuid' => 'conta-debito-preset',
            'historico_conta_credito_uuid' => 'conta-credito-preset',
        ]);

        $vinculoRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $vinculoRepo->method('findAtivoByOperacaoAndEmpresa')
            ->with('op-2', 'empresa-2')
            ->willReturn($vinculo);

        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $historicoRepo->expects($this->once())
            ->method('findByUuid')
            ->with('hist-override')
            ->willReturn($this->hydrateModel(Historico::class, [
                'uuid' => 'hist-override',
                'conta_debito_uuid' => 'conta-debito-override',
                'conta_credito_uuid' => 'conta-credito-override',
            ]));

        $lancamentoRepo = $this->createMock(LancamentoRepository::class);
        $lancamentoRepo->expects($this->once())
            ->method('createWithDetalhes')
            ->with(
                $this->anything(),
                $this->callback(function (array $detalhes) {
                    $this->assertSame('hist-override', $detalhes[0]['historico_uuid']);
                    $this->assertSame('conta-debito-override', $detalhes[0]['conta_uuid']);
                    $this->assertSame('conta-credito-override', $detalhes[1]['conta_uuid']);
                    return true;
                })
            )
            ->willReturn($this->hydrateModel(Lancamento::class, ['uuid' => 'lanc-2']));

        $service = new ContabilizacaoPorOperacaoPadraoService(
            $lancamentoRepo,
            $vinculoRepo,
            $historicoRepo,
            $empresaRepo,
            $pessoaRepo,
        );

        $result = $service->contabilizar([
            'uuid_pessoa' => 'empresa-2',
            'operacao_padrao_uuid' => 'op-2',
            'historico_uuid' => 'hist-override',
            'valor' => 200,
            'data_lancamento' => '2026-02-19',
        ]);

        $this->assertSame('lanc-2', $result->uuid);
    }

    public function test_contabilizar_throws_when_vinculo_not_found_or_inactive(): void
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->method('getByPessoaUuid')
            ->willReturn($this->hydrateModel(Empresa::class, ['uuid' => 'empresa-3', 'pessoa_uuid' => 'empresa-3']));

        $pessoaRepo = $this->createMock(PessoaRepository::class);
        $historicoRepo = $this->createMock(HistoricoRepository::class);

        $vinculoRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $vinculoRepo->expects($this->once())
            ->method('findAtivoByOperacaoAndEmpresa')
            ->with('op-3', 'empresa-3')
            ->willReturn(null);

        $lancamentoRepo = $this->createMock(LancamentoRepository::class);
        $lancamentoRepo->expects($this->never())->method('createWithDetalhes');

        $service = new ContabilizacaoPorOperacaoPadraoService(
            $lancamentoRepo,
            $vinculoRepo,
            $historicoRepo,
            $empresaRepo,
            $pessoaRepo,
        );

        $this->expectException(DomainException::class);
        $service->contabilizar([
            'uuid_pessoa' => 'empresa-3',
            'operacao_padrao_uuid' => 'op-3',
            'valor' => 80,
            'data_lancamento' => '2026-02-19',
        ]);
    }

    public function test_contabilizar_throws_when_override_historico_not_found(): void
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->method('getByPessoaUuid')
            ->willReturn($this->hydrateModel(Empresa::class, ['uuid' => 'empresa-4', 'pessoa_uuid' => 'empresa-4']));

        $pessoaRepo = $this->createMock(PessoaRepository::class);

        $vinculoRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $vinculoRepo->method('findAtivoByOperacaoAndEmpresa')
            ->willReturn($this->hydrateModel(OperacaoPadraoEmpresa::class, [
                'historico_uuid' => 'hist-preset',
                'historico_conta_debito_uuid' => 'conta-debito-preset',
                'historico_conta_credito_uuid' => 'conta-credito-preset',
            ]));

        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $historicoRepo->expects($this->once())
            ->method('findByUuid')
            ->with('hist-invalido')
            ->willReturn(null);

        $lancamentoRepo = $this->createMock(LancamentoRepository::class);
        $lancamentoRepo->expects($this->never())->method('createWithDetalhes');

        $service = new ContabilizacaoPorOperacaoPadraoService(
            $lancamentoRepo,
            $vinculoRepo,
            $historicoRepo,
            $empresaRepo,
            $pessoaRepo,
        );

        $this->expectException(DomainException::class);
        $service->contabilizar([
            'uuid_pessoa' => 'empresa-4',
            'operacao_padrao_uuid' => 'op-4',
            'historico_uuid' => 'hist-invalido',
            'valor' => 80,
            'data_lancamento' => '2026-02-19',
        ]);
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
