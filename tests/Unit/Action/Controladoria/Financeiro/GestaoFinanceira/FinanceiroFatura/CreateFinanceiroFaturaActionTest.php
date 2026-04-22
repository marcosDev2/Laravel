<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\CreateFinanceiroFaturaAction;
use App\Enums\HistoricoTipo;
use App\Models\Controladoria\Historico;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Services\Arquivos\ArquivoStorageService;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorHistoricoService;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorOperacaoPadraoService;
use App\Services\Controladoria\EmpresaCadastroCompatibilityService;
use Tests\TestCase;

class CreateFinanceiroFaturaActionTest extends TestCase
{
    public function test_contabilizar_cadastro_consolidado_usa_valor_total_das_parcelas_para_historico(): void
    {
        $contabilizacaoHistorico = $this->createMock(ContabilizacaoPorHistoricoService::class);
        $contabilizacaoHistorico->expects($this->once())
            ->method('contabilizar')
            ->with($this->callback(function (array $payload): bool {
                return $payload['uuid_pessoa'] === 'empresa-pessoa-uuid'
                    && $payload['pessoa_uuid'] === 'pessoa-uuid'
                    && $payload['historico_uuid'] === 'historico-uuid'
                    && $payload['valor'] === 10000.0
                    && $payload['data_lancamento'] === '2026-04-22'
                    && $payload['documento'] === 'DOC-10K';
            }));

        $contabilizacaoOperacao = $this->createMock(ContabilizacaoPorOperacaoPadraoService::class);
        $contabilizacaoOperacao->expects($this->never())->method('contabilizar');

        $action = $this->makeAction($contabilizacaoHistorico, $contabilizacaoOperacao);

        $action->publicContabilizarCadastroConsolidado(
            data: [
                'data_lancamento' => '2026-04-22',
                'documento' => 'DOC-10K',
                'parcelas' => array_fill(0, 10, [
                    'valor' => 1000.0,
                    'data_vencimento' => '2026-05-10',
                ]),
            ],
            empresa: $this->makeEmpresa(),
            pessoa: $this->makePessoa(),
            historico: $this->makeHistorico(),
            tipoValue: HistoricoTipo::ENTRADA->value,
            adiantamento: false
        );
    }

    public function test_contabilizar_cadastro_consolidado_usa_valor_total_das_parcelas_para_adiantamento(): void
    {
        $contabilizacaoHistorico = $this->createMock(ContabilizacaoPorHistoricoService::class);
        $contabilizacaoHistorico->expects($this->never())->method('contabilizar');

        $contabilizacaoOperacao = $this->createMock(ContabilizacaoPorOperacaoPadraoService::class);
        $contabilizacaoOperacao->expects($this->once())
            ->method('contabilizar')
            ->with($this->callback(function (array $payload): bool {
                return $payload['uuid_pessoa'] === 'empresa-pessoa-uuid'
                    && $payload['pessoa_uuid'] === 'pessoa-uuid'
                    && $payload['valor'] === 10000.0
                    && $payload['data_lancamento'] === '2026-04-22'
                    && $payload['documento'] === 'DOC-10K'
                    && $payload['operacao_padrao_uuid'] === '051b1b89-56a8-4e62-937e-2195e4ce874e';
            }));

        $action = $this->makeAction($contabilizacaoHistorico, $contabilizacaoOperacao);

        $action->publicContabilizarCadastroConsolidado(
            data: [
                'data_lancamento' => '2026-04-22',
                'documento' => 'DOC-10K',
                'parcelas' => [
                    ['valor' => 2500.0, 'data_vencimento' => '2026-05-10'],
                    ['valor' => 2500.0, 'data_vencimento' => '2026-06-10'],
                    ['valor' => 5000.0, 'data_vencimento' => '2026-07-10'],
                ],
            ],
            empresa: $this->makeEmpresa(),
            pessoa: $this->makePessoa(),
            historico: $this->makeHistorico(),
            tipoValue: HistoricoTipo::ENTRADA->value,
            adiantamento: true
        );
    }

    private function makeAction(
        ContabilizacaoPorHistoricoService $contabilizacaoHistorico,
        ContabilizacaoPorOperacaoPadraoService $contabilizacaoOperacao
    ): CreateFinanceiroFaturaAction {
        return new class(
            $this->createMock(ArquivoStorageService::class),
            $this->createMock(FinanceiroFaturaRepository::class),
            $contabilizacaoHistorico,
            $contabilizacaoOperacao,
            $this->createMock(EmpresaRepository::class),
            $this->createMock(EmpresaCadastroCompatibilityService::class),
        ) extends CreateFinanceiroFaturaAction {
            public function publicContabilizarCadastroConsolidado(
                array $data,
                Empresa $empresa,
                Pessoa $pessoa,
                Historico $historico,
                ?int $tipoValue,
                bool $adiantamento
            ): void {
                $this->contabilizarCadastroConsolidado($data, $empresa, $pessoa, $historico, $tipoValue, $adiantamento);
            }
        };
    }

    private function makeEmpresa(): Empresa
    {
        $empresa = new Empresa();
        $empresa->pessoa_uuid = 'empresa-pessoa-uuid';

        return $empresa;
    }

    private function makePessoa(): Pessoa
    {
        $pessoa = new Pessoa();
        $pessoa->uuid = 'pessoa-uuid';

        return $pessoa;
    }

    private function makeHistorico(): Historico
    {
        $historico = new Historico();
        $historico->uuid = 'historico-uuid';

        return $historico;
    }
}
