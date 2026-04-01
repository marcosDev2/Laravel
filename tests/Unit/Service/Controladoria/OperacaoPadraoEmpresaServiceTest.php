<?php

namespace Tests\Unit\Service\Controladoria;

use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\OperacaoPadrao;
use App\Models\Controladoria\OperacaoPadraoEmpresa;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\OperacaoPadraoEmpresaRepository;
use App\Repositories\Controladoria\OperacaoPadraoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Services\Controladoria\OperacaoPadraoEmpresaService;
use DomainException;
use PHPUnit\Framework\TestCase;

class OperacaoPadraoEmpresaServiceTest extends TestCase
{
    public function test_create_accepts_pessoa_uuid_and_resolves_empresa_for_new_link(): void
    {
        $operacao = new OperacaoPadrao();
        $operacao->uuid = 'op-1';
        $operacao->precisa_fluxo = false;

        $empresa = $this->makeEmpresa('empresa-1', 'Empresa Um');
        $empresa->pessoa_uuid = 'pessoa-1';

        $historico = new Historico();
        $historico->uuid = 'hist-1';
        $historico->conta_debito_uuid = 'deb-1';
        $historico->conta_credito_uuid = 'cred-1';

        $pivotCriado = new OperacaoPadraoEmpresa();
        $pivotCriado->uuid = 'pivot-1';

        $pivotRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $pivotRepo->expects($this->once())
            ->method('findByOperacaoAndEmpresa')
            ->with('op-1', 'empresa-1')
            ->willReturn(null);
        $pivotRepo->expects($this->once())
            ->method('create')
            ->with($this->callback(function (array $payload): bool {
                return $payload['operacao_padrao_uuid'] === 'op-1'
                    && $payload['empresa_uuid'] === 'empresa-1'
                    && $payload['historico_uuid'] === 'hist-1'
                    && $payload['historico_conta_debito_uuid'] === 'deb-1'
                    && $payload['historico_conta_credito_uuid'] === 'cred-1'
                    && array_key_exists('uuid', $payload);
            }))
            ->willReturn($pivotCriado);

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())
            ->method('findByPessoaUuid')
            ->with('pessoa-1')
            ->willReturn($empresa);
        $empresaRepo->expects($this->never())
            ->method('findByUuid');

        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $historicoRepo->expects($this->once())
            ->method('findByUuid')
            ->with('hist-1')
            ->willReturn($historico);

        $service = $this->makeService(
            $pivotRepo,
            $empresaRepo,
            $historicoRepo,
            $this->createMock(CentroDeCustoRepository::class),
            $this->createMock(PlanoDeContaRepository::class),
            $this->createMock(OperacaoPadraoRepository::class),
        );

        $result = $service->create($operacao, [
            'pessoa_uuid' => 'pessoa-1',
            'historico_uuid' => 'hist-1',
        ]);

        $this->assertSame($pivotCriado, $result);
    }

    public function test_get_resumo_by_empresa_uuid_accepts_pessoa_uuid_identifier(): void
    {
        $empresa = $this->makeEmpresa('empresa-1', 'Empresa Um');
        $empresa->pessoa_uuid = 'pessoa-1';

        $pivotRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $pivotRepo->expects($this->once())
            ->method('listByEmpresaUuid')
            ->with('empresa-1')
            ->willReturn(collect());

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())
            ->method('findByUuid')
            ->with('pessoa-1')
            ->willReturn(null);
        $empresaRepo->expects($this->once())
            ->method('findByPessoaUuid')
            ->with('pessoa-1')
            ->willReturn($empresa);

        $service = $this->makeService(
            $pivotRepo,
            $empresaRepo,
            $this->createMock(HistoricoRepository::class),
            $this->createMock(CentroDeCustoRepository::class),
            $this->createMock(PlanoDeContaRepository::class),
            $this->createMock(OperacaoPadraoRepository::class),
        );

        $result = $service->getResumoByEmpresaUuid('pessoa-1');

        $this->assertSame('empresa-1', $result['empresa_uuid']);
        $this->assertSame(0, $result['total_operacoes']);
    }

    public function test_get_resumo_by_empresa_uuid_returns_unique_accounts_and_cost_centers(): void
    {
        $empresa = $this->makeEmpresa('empresa-1', 'Empresa Um');
        $pivotA = $this->makePivot(
            'pivot-a',
            'op-1',
            'Operacao A',
            'hist-1',
            'Historico 1',
            'deb-1',
            'Conta Debito 1',
            'cred-1',
            'Conta Credito 1',
            'fluxo-1',
            'Conta Fluxo 1',
            'centro-1',
            'Centro 1'
        );
        $pivotB = $this->makePivot(
            'pivot-b',
            'op-2',
            'Operacao B',
            'hist-2',
            'Historico 2',
            'deb-1',
            'Conta Debito 1',
            'cred-2',
            'Conta Credito 2',
            null,
            null,
            'centro-2',
            'Centro 2'
        );

        $pivotRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $pivotRepo->expects($this->once())
            ->method('listByEmpresaUuid')
            ->with('empresa-1')
            ->willReturn(collect([$pivotA, $pivotB]));

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())
            ->method('findByUuid')
            ->with('empresa-1')
            ->willReturn($empresa);

        $service = $this->makeService(
            $pivotRepo,
            $empresaRepo,
            $this->createMock(HistoricoRepository::class),
            $this->createMock(CentroDeCustoRepository::class),
            $this->createMock(PlanoDeContaRepository::class),
            $this->createMock(OperacaoPadraoRepository::class),
        );

        $result = $service->getResumoByEmpresaUuid('empresa-1');

        $this->assertSame('empresa-1', $result['empresa_uuid']);
        $this->assertSame('Empresa Um', $result['empresa_nome']);
        $this->assertSame(2, $result['total_operacoes']);
        $this->assertCount(1, $result['contas_debito']);
        $this->assertCount(2, $result['contas_credito']);
        $this->assertCount(1, $result['contas_fluxo']);
        $this->assertCount(2, $result['centros_de_custo']);
        $this->assertCount(2, $result['operacoes']);
    }

    public function test_get_resumo_by_empresa_uuid_throws_when_empresa_not_found(): void
    {
        $pivotRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $pivotRepo->expects($this->never())->method('listByEmpresaUuid');

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())
            ->method('findByUuid')
            ->with('empresa-invalida')
            ->willReturn(null);

        $service = $this->makeService(
            $pivotRepo,
            $empresaRepo,
            $this->createMock(HistoricoRepository::class),
            $this->createMock(CentroDeCustoRepository::class),
            $this->createMock(PlanoDeContaRepository::class),
            $this->createMock(OperacaoPadraoRepository::class),
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Empresa não encontrada.');

        $service->getResumoByEmpresaUuid('empresa-invalida');
    }

    public function test_replicate_from_empresa_base_creates_and_updates_links(): void
    {
        $empresaBase = $this->makeEmpresa('empresa-base', 'Empresa Base');
        $empresaDestino = $this->makeEmpresa('empresa-destino', 'Empresa Destino');

        $pivotBaseA = $this->makePivot(
            'base-a',
            'op-1',
            'Operacao A',
            'hist-1',
            'Historico 1',
            'deb-1',
            'Conta Debito 1',
            'cred-1',
            'Conta Credito 1',
            'fluxo-1',
            'Conta Fluxo 1',
            'centro-1',
            'Centro 1'
        );
        $pivotBaseB = $this->makePivot(
            'base-b',
            'op-2',
            'Operacao B',
            'hist-2',
            'Historico 2',
            'deb-2',
            'Conta Debito 2',
            'cred-2',
            'Conta Credito 2',
            null,
            null,
            null,
            null
        );

        $existenteDestino = $this->makePivot(
            'dest-existente',
            'op-1',
            'Operacao A',
            'hist-old',
            'Historico Antigo',
            'deb-old',
            'Debito Antigo',
            'cred-old',
            'Credito Antigo',
            null,
            null,
            null,
            null
        );

        $pivotRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $pivotRepo->expects($this->once())
            ->method('listByEmpresaUuid')
            ->with('empresa-base')
            ->willReturn(collect([$pivotBaseA, $pivotBaseB]));

        $pivotRepo->expects($this->exactly(2))
            ->method('findByOperacaoAndEmpresa')
            ->willReturnMap([
                ['op-1', 'empresa-destino', $existenteDestino],
                ['op-2', 'empresa-destino', null],
            ]);

        $pivotRepo->expects($this->once())
            ->method('update')
            ->with(
                $existenteDestino,
                $this->callback(function (array $payload) {
                    return $payload['historico_uuid'] === 'hist-1'
                        && $payload['historico_conta_debito_uuid'] === 'deb-1'
                        && $payload['historico_conta_credito_uuid'] === 'cred-1'
                        && $payload['conta_fluxo_uuid'] === 'fluxo-1'
                        && $payload['centro_de_custo_uuid'] === 'centro-1'
                        && $payload['ativo'] === true;
                })
            )
            ->willReturnCallback(function (OperacaoPadraoEmpresa $model, array $payload) {
                foreach ($payload as $key => $value) {
                    $model->{$key} = $value;
                }
                return $model;
            });

        $pivotRepo->expects($this->once())
            ->method('create')
            ->with($this->callback(function (array $payload) {
                return $payload['empresa_uuid'] === 'empresa-destino'
                    && $payload['operacao_padrao_uuid'] === 'op-2'
                    && $payload['historico_uuid'] === 'hist-2'
                    && $payload['historico_conta_debito_uuid'] === 'deb-2'
                    && $payload['historico_conta_credito_uuid'] === 'cred-2'
                    && array_key_exists('uuid', $payload);
            }))
            ->willReturnCallback(function (array $payload) use ($pivotBaseB) {
                $novo = clone $pivotBaseB;
                foreach ($payload as $key => $value) {
                    $novo->{$key} = $value;
                }
                $novo->uuid = $payload['uuid'];
                return $novo;
            });

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->exactly(2))
            ->method('findByUuid')
            ->willReturnMap([
                ['empresa-base', $empresaBase],
                ['empresa-destino', $empresaDestino],
            ]);

        $service = $this->makeService(
            $pivotRepo,
            $empresaRepo,
            $this->createMock(HistoricoRepository::class),
            $this->createMock(CentroDeCustoRepository::class),
            $this->createMock(PlanoDeContaRepository::class),
            $this->createMock(OperacaoPadraoRepository::class),
        );

        $result = $service->replicateFromEmpresaBase('empresa-base', 'empresa-destino');

        $this->assertSame('empresa-base', $result['empresa_base_uuid']);
        $this->assertSame('empresa-destino', $result['empresa_destino_uuid']);
        $this->assertSame(2, $result['total_replicadas']);
        $this->assertSame('atualizado', $result['operacoes'][0]['acao']);
        $this->assertSame('criado', $result['operacoes'][1]['acao']);
    }

    public function test_replicate_from_empresa_base_throws_when_base_has_no_links(): void
    {
        $empresaBase = $this->makeEmpresa('empresa-base', 'Empresa Base');
        $empresaDestino = $this->makeEmpresa('empresa-destino', 'Empresa Destino');

        $pivotRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $pivotRepo->expects($this->once())
            ->method('listByEmpresaUuid')
            ->with('empresa-base')
            ->willReturn(collect());

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->exactly(2))
            ->method('findByUuid')
            ->willReturnMap([
                ['empresa-base', $empresaBase],
                ['empresa-destino', $empresaDestino],
            ]);

        $service = $this->makeService(
            $pivotRepo,
            $empresaRepo,
            $this->createMock(HistoricoRepository::class),
            $this->createMock(CentroDeCustoRepository::class),
            $this->createMock(PlanoDeContaRepository::class),
            $this->createMock(OperacaoPadraoRepository::class),
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Empresa base não possui operações para replicação.');

        $service->replicateFromEmpresaBase('empresa-base', 'empresa-destino');
    }

    private function makeService(
        OperacaoPadraoEmpresaRepository $pivotRepo,
        EmpresaRepository $empresaRepo,
        HistoricoRepository $historicoRepo,
        CentroDeCustoRepository $centroRepo,
        PlanoDeContaRepository $planoRepo,
        OperacaoPadraoRepository $operacaoRepo
    ): OperacaoPadraoEmpresaService {
        return new OperacaoPadraoEmpresaService(
            $pivotRepo,
            $empresaRepo,
            $historicoRepo,
            $centroRepo,
            $planoRepo,
            $operacaoRepo
        );
    }

    private function makeEmpresa(string $uuid, string $nome): Empresa
    {
        $pessoa = new Pessoa();
        $pessoa->nome = $nome;

        $empresa = new Empresa();
        $empresa->uuid = $uuid;
        $empresa->setRelation('pessoa', $pessoa);

        return $empresa;
    }

    private function makePivot(
        string $uuid,
        string $operacaoUuid,
        string $operacaoDescricao,
        string $historicoUuid,
        string $historicoDescricao,
        string $debitoUuid,
        string $debitoDescricao,
        string $creditoUuid,
        string $creditoDescricao,
        ?string $fluxoUuid,
        ?string $fluxoDescricao,
        ?string $centroUuid,
        ?string $centroDescricao
    ): OperacaoPadraoEmpresa {
        $operacao = new OperacaoPadrao();
        $operacao->uuid = $operacaoUuid;
        $operacao->descricao = $operacaoDescricao;

        $historico = new Historico();
        $historico->uuid = $historicoUuid;
        $historico->descricao = $historicoDescricao;

        $contaDebito = new PlanoDeContas();
        $contaDebito->uuid = $debitoUuid;
        $contaDebito->descricao = $debitoDescricao;

        $contaCredito = new PlanoDeContas();
        $contaCredito->uuid = $creditoUuid;
        $contaCredito->descricao = $creditoDescricao;

        $pivot = new OperacaoPadraoEmpresa();
        $pivot->uuid = $uuid;
        $pivot->operacao_padrao_uuid = $operacaoUuid;
        $pivot->historico_uuid = $historicoUuid;
        $pivot->historico_conta_debito_uuid = $debitoUuid;
        $pivot->historico_conta_credito_uuid = $creditoUuid;
        $pivot->conta_fluxo_uuid = $fluxoUuid;
        $pivot->centro_de_custo_uuid = $centroUuid;
        $pivot->ativo = true;
        $pivot->setRelation('operacao', $operacao);
        $pivot->setRelation('historico', $historico);
        $pivot->setRelation('contaDebito', $contaDebito);
        $pivot->setRelation('contaCredito', $contaCredito);

        if ($fluxoUuid !== null) {
            $contaFluxo = new PlanoDeContas();
            $contaFluxo->uuid = $fluxoUuid;
            $contaFluxo->descricao = $fluxoDescricao;
            $pivot->setRelation('contaFluxo', $contaFluxo);
        } else {
            $pivot->setRelation('contaFluxo', null);
        }

        if ($centroUuid !== null) {
            $centro = new CentroDeCusto();
            $centro->uuid = $centroUuid;
            $centro->descricao = $centroDescricao;
            $pivot->setRelation('centroDeCusto', $centro);
        } else {
            $pivot->setRelation('centroDeCusto', null);
        }

        return $pivot;
    }
}
