<?php

namespace Tests\Unit\Service\Controladoria\Contabilidade\GestaoContabil;

use App\Enums\HistoricoTipo;
use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Historico;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoBaixaFinanceiroFaturaService;
use App\Services\Controladoria\Contabilidade\GestaoContabil\LancamentoService;
use App\Services\Controladoria\EmpresaCadastroCompatibilityService;
use DomainException;
use Tests\TestCase;

class ContabilizacaoBaixaFinanceiroFaturaServiceTest extends TestCase
{
    public function test_contabilizar_baixa_direta_entrada_usa_conta_fluxo_contra_conta_do_titulo(): void
    {
        $fatura = $this->makeFatura([
            'tipo' => HistoricoTipo::ENTRADA->value,
            'conta_fluxo_uuid' => 'fluxo-uuid',
        ], [
            'uuid' => 'historico-uuid',
            'conta_debito_uuid' => 'titulo-receber-uuid',
            'conta_credito_uuid' => 'receita-uuid',
        ]);

        $lancamento = new Lancamento();

        $compatibility = $this->createMock(EmpresaCadastroCompatibilityService::class);
        $compatibility->expects($this->once())
            ->method('assertHistoricoSupportsEmpresas')
            ->with('historico-uuid', ['empresa-pessoa-uuid']);
        $compatibility->expects($this->exactly(3))
            ->method('assertPlanoSupportsEmpresas')
            ->willReturnCallback(function (
                string $uuid,
                array $uuidPessoas,
                string $label = 'Conta',
                ?bool $requireContaFluxo = null
            ): void {
                $this->assertContains($uuid, ['titulo-receber-uuid', 'receita-uuid', 'fluxo-uuid']);
                $this->assertSame(['empresa-pessoa-uuid'], $uuidPessoas);
                $this->assertContains($label, ['Conta de débito', 'Conta de crédito', 'Conta de fluxo']);
                $this->assertContains($requireContaFluxo, [null, true]);
            });

        $lancamentoService = $this->createMock(LancamentoService::class);
        $lancamentoService->expects($this->once())
            ->method('createFromContas')
            ->with($this->callback(function (array $payload): bool {
                return $payload['uuid_pessoa'] === 'empresa-pessoa-uuid'
                    && $payload['pessoa_uuid'] === 'pessoa-uuid'
                    && $payload['historico_uuid'] === 'historico-uuid'
                    && $payload['valor'] === 150.75
                    && $payload['data_lancamento'] === '2026-04-22'
                    && $payload['documento'] === 'DOC-001'
                    && $payload['conta_debito_uuid'] === 'fluxo-uuid'
                    && $payload['conta_credito_uuid'] === 'titulo-receber-uuid';
            }))
            ->willReturn($lancamento);

        $service = new ContabilizacaoBaixaFinanceiroFaturaService($lancamentoService, $compatibility);

        $result = $service->contabilizarBaixaDireta($fatura, 150.75, '2026-04-22');

        $this->assertSame($lancamento, $result);
    }

    public function test_contabilizar_baixa_direta_saida_usa_conta_do_titulo_contra_conta_fluxo(): void
    {
        $fatura = $this->makeFatura([
            'tipo' => HistoricoTipo::SAIDA->value,
            'conta_fluxo_uuid' => 'fluxo-uuid',
        ], [
            'uuid' => 'historico-uuid',
            'conta_debito_uuid' => 'despesa-uuid',
            'conta_credito_uuid' => 'titulo-pagar-uuid',
        ]);

        $lancamento = new Lancamento();

        $compatibility = $this->createMock(EmpresaCadastroCompatibilityService::class);
        $compatibility->expects($this->once())
            ->method('assertHistoricoSupportsEmpresas')
            ->with('historico-uuid', ['empresa-pessoa-uuid']);
        $compatibility->expects($this->exactly(3))
            ->method('assertPlanoSupportsEmpresas')
            ->willReturnCallback(function (
                string $uuid,
                array $uuidPessoas,
                string $label = 'Conta',
                ?bool $requireContaFluxo = null
            ): void {
                $this->assertContains($uuid, ['despesa-uuid', 'titulo-pagar-uuid', 'fluxo-uuid']);
                $this->assertSame(['empresa-pessoa-uuid'], $uuidPessoas);
                $this->assertContains($label, ['Conta de débito', 'Conta de crédito', 'Conta de fluxo']);
                $this->assertContains($requireContaFluxo, [null, true]);
            });

        $lancamentoService = $this->createMock(LancamentoService::class);
        $lancamentoService->expects($this->once())
            ->method('createFromContas')
            ->with($this->callback(function (array $payload): bool {
                return $payload['conta_debito_uuid'] === 'titulo-pagar-uuid'
                    && $payload['conta_credito_uuid'] === 'fluxo-uuid'
                    && $payload['valor'] === 88.9;
            }))
            ->willReturn($lancamento);

        $service = new ContabilizacaoBaixaFinanceiroFaturaService($lancamentoService, $compatibility);

        $result = $service->contabilizarBaixaDireta($fatura, 88.9, '2026-04-22');

        $this->assertSame($lancamento, $result);
    }

    public function test_estornar_baixa_direta_inverte_as_contas_da_baixa(): void
    {
        $fatura = $this->makeFatura([
            'tipo' => HistoricoTipo::ENTRADA->value,
            'conta_fluxo_uuid' => 'fluxo-uuid',
        ], [
            'uuid' => 'historico-uuid',
            'conta_debito_uuid' => 'titulo-receber-uuid',
            'conta_credito_uuid' => 'receita-uuid',
        ]);

        $lancamento = new Lancamento();

        $compatibility = $this->createMock(EmpresaCadastroCompatibilityService::class);
        $compatibility->method('assertHistoricoSupportsEmpresas');
        $compatibility->method('assertPlanoSupportsEmpresas');

        $lancamentoService = $this->createMock(LancamentoService::class);
        $lancamentoService->expects($this->once())
            ->method('createFromContas')
            ->with($this->callback(function (array $payload): bool {
                return $payload['conta_debito_uuid'] === 'titulo-receber-uuid'
                    && $payload['conta_credito_uuid'] === 'fluxo-uuid'
                    && $payload['valor'] === 200.0;
            }))
            ->willReturn($lancamento);

        $service = new ContabilizacaoBaixaFinanceiroFaturaService($lancamentoService, $compatibility);

        $result = $service->estornarBaixaDireta($fatura, 200.0, '2026-04-23');

        $this->assertSame($lancamento, $result);
    }

    public function test_contabilizar_baixa_direta_fails_when_historico_is_missing(): void
    {
        $fatura = $this->makeFatura([
            'historico_uuid' => null,
        ], null);

        $service = new ContabilizacaoBaixaFinanceiroFaturaService(
            $this->createMock(LancamentoService::class),
            $this->createMock(EmpresaCadastroCompatibilityService::class)
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Fatura sem histórico não pode ser contabilizada na baixa.');

        $service->contabilizarBaixaDireta($fatura, 100.0, '2026-04-22');
    }

    public function test_contabilizar_baixa_direta_fails_when_conta_fluxo_is_missing(): void
    {
        $fatura = $this->makeFatura([
            'conta_fluxo_uuid' => null,
        ], [
            'uuid' => 'historico-uuid',
            'conta_debito_uuid' => 'debito-uuid',
            'conta_credito_uuid' => 'credito-uuid',
        ]);

        $service = new ContabilizacaoBaixaFinanceiroFaturaService(
            $this->createMock(LancamentoService::class),
            $this->createMock(EmpresaCadastroCompatibilityService::class)
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Fatura sem conta de fluxo não pode ser contabilizada na baixa.');

        $service->contabilizarBaixaDireta($fatura, 100.0, '2026-04-22');
    }

    private function makeFatura(array $overrides, ?array $historicoAttributes): FinanceiroFatura
    {
        $fatura = new FinanceiroFatura();
        $fatura->forceFill(array_merge([
            'uuid' => 'fatura-uuid',
            'uuid_pessoa' => 'empresa-pessoa-uuid',
            'pessoa_uuid' => 'pessoa-uuid',
            'historico_uuid' => 'historico-uuid',
            'conta_fluxo_uuid' => 'fluxo-uuid',
            'tipo' => HistoricoTipo::ENTRADA->value,
            'documento' => 'DOC-001',
        ], $overrides));

        if ($historicoAttributes !== null) {
            $historico = new Historico();
            $historico->forceFill($historicoAttributes);
            $fatura->setRelation('historico', $historico);
        }

        return $fatura;
    }
}
