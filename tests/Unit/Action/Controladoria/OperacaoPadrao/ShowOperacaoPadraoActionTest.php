<?php

namespace Tests\Unit\Actions\Controladoria\OperacaoPadrao;

use App\Actions\Controladoria\OperacaoPadrao\ShowOperacaoPadraoAction;
use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\OperacaoPadrao;
use App\Models\Controladoria\OperacaoPadraoEmpresa;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Repositories\Controladoria\OperacaoPadraoRepository;
use DomainException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PHPUnit\Framework\TestCase;

class ShowOperacaoPadraoActionTest extends TestCase
{
    public function test_execute_throws_exception_when_operacao_not_found(): void
    {
        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('missing')->willReturn(null);

        $action = new ShowOperacaoPadraoAction($repo);

        $this->expectException(DomainException::class);
        $action->execute('missing');
    }

    public function test_execute_returns_formatted_payload_with_empresas(): void
    {
        $historico = new Historico();
        $historico->uuid = 'hist-uuid';
        $historico->descricao = 'Historico Fluxo';

        $empresa = new Empresa();
        $empresa->uuid = 'emp-uuid';
        $pessoa = new Pessoa();
        $pessoa->uuid = 'pessoa-uuid';
        $pessoa->nome = 'Empresa Teste';
        $empresa->setRelation('pessoa', $pessoa);

        $contaDebito = new PlanoDeContas();
        $contaDebito->descricao = 'Conta Debito';
        $contaCredito = new PlanoDeContas();
        $contaCredito->descricao = 'Conta Credito';
        $contaFluxo = new PlanoDeContas();
        $contaFluxo->descricao = 'Conta Fluxo';
        $contaFluxo->uuid = 'fluxo-uuid';

        $centro = new CentroDeCusto();
        $centro->uuid = 'centro-uuid';
        $centro->descricao = 'Centro Operacional';

        $pivot = new OperacaoPadraoEmpresa();
        $pivot->uuid = 'pivot-uuid';
        $pivot->historico_conta_debito_uuid = 'deb-uuid';
        $pivot->historico_conta_credito_uuid = 'cred-uuid';
        $pivot->ativo = 1;
        $pivot->setRelation('historico', $historico);
        $pivot->setRelation('empresa', $empresa);
        $pivot->setRelation('contaDebito', $contaDebito);
        $pivot->setRelation('contaCredito', $contaCredito);
        $pivot->setRelation('contaFluxo', $contaFluxo);
        $pivot->setRelation('centroDeCusto', $centro);

        $operacao = new class extends OperacaoPadrao {
            public array $loaded = [];
            public function load($relations): self
            {
                $payload = func_num_args() > 1 ? func_get_args() : [$relations];
                $this->loaded[] = $payload;
                return $this;
            }
        };
        $operacao->uuid = 'op-uuid';
        $operacao->descricao = 'Operacao Padrao';
        $operacao->precisa_fluxo = 1;
        $operacao->ativo = 0;
        $operacao->setRelation('empresas', new EloquentCollection([$pivot]));

        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('op-uuid')->willReturn($operacao);

        $action = new ShowOperacaoPadraoAction($repo);
        $result = $action->execute('op-uuid');

        $this->assertSame('op-uuid', $result['data']['uuid']);
        $this->assertSame('Operacao Padrao', $result['data']['descricao']);
        $this->assertTrue($result['data']['precisa_fluxo']);
        $this->assertFalse($result['data']['ativo']);
        $this->assertCount(1, $result['data']['empresas']);

        $pivotPayload = $result['data']['empresas'][0];
        $this->assertSame('pivot-uuid', $pivotPayload['uuid']);
        $this->assertSame('emp-uuid', $pivotPayload['empresa_uuid']);
        $this->assertSame('pessoa-uuid', $pivotPayload['pessoa_uuid']);
        $this->assertSame('Empresa Teste', $pivotPayload['empresa_nome']);
        $this->assertSame('hist-uuid', $pivotPayload['historico_uuid']);
        $this->assertSame('Historico Fluxo', $pivotPayload['historico_nome']);
        $this->assertSame('deb-uuid', $pivotPayload['historico_conta_debito_uuid']);
        $this->assertSame('Conta Debito', $pivotPayload['historico_conta_debito_nome']);
        $this->assertSame('cred-uuid', $pivotPayload['historico_conta_credito_uuid']);
        $this->assertSame('Conta Credito', $pivotPayload['historico_conta_credito_nome']);
        $this->assertSame('fluxo-uuid', $pivotPayload['conta_fluxo_uuid']);
        $this->assertSame('Conta Fluxo', $pivotPayload['conta_fluxo_nome']);
        $this->assertSame('centro-uuid', $pivotPayload['centro_de_custo_uuid']);
        $this->assertSame('Centro Operacional', $pivotPayload['centro_de_custo_nome']);
        $this->assertTrue($pivotPayload['ativo']);

        $this->assertNotEmpty($operacao->loaded);
    }
}
