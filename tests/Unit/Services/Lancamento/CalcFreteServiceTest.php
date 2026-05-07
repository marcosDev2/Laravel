<?php

namespace Tests\Unit\Services\Lancamento;

use App\Services\Lancamento\CalcFreteService;
use DomainException;
use InvalidArgumentException;
use Tests\TestCase;

class CalcFreteServiceTest extends TestCase
{
    public function test_execute_calcula_fluxo_basico_do_controller_legado(): void
    {
        $service = new CalcFreteService;

        $result = $service->execute($this->basePayload());

        $this->assertSame([
            'valor_recalculado' => 810.0,
            'valor_quebra' => 0.0,
            'valor_pagar' => 840.0,
            'total_desconto' => 240.0,
        ], $result);
    }

    public function test_execute_aplica_quebra_parcial_com_tolerancia(): void
    {
        $service = new CalcFreteService;

        $result = $service->execute(array_merge($this->basePayload(), [
            'aplicar_quebra' => true,
            'tolerancia' => 2.5,
            'tipo_quebra' => 'P',
            'peso_carga' => 1000,
            'peso_chegada' => 900,
            'valor_mercadoria' => 5000,
        ]));

        $this->assertSame(375.0, $result['valor_quebra']);
        $this->assertSame(465.0, $result['valor_pagar']);
    }

    public function test_execute_aplica_quebra_total_quando_tipo_nao_for_p(): void
    {
        $service = new CalcFreteService;

        $result = $service->execute(array_merge($this->basePayload(), [
            'aplicar_quebra' => true,
            'tolerancia' => 2.5,
            'tipo_quebra' => 'T',
            'peso_carga' => 1000,
            'peso_chegada' => 900,
            'valor_mercadoria' => 5000,
        ]));

        $this->assertSame(500.0, $result['valor_quebra']);
        $this->assertSame(340.0, $result['valor_pagar']);
    }

    public function test_execute_recalcula_frete_pela_diferenca_de_peso(): void
    {
        $service = new CalcFreteService;

        $result = $service->execute(array_merge($this->basePayload(), [
            'recalcular_frete' => true,
            'peso_carga' => 1000,
            'peso_chegada' => 900,
            'valor_frete' => 1000,
            'valor_acrescimo' => 50,
            'valor_adiantamentos' => 100,
            'valor_pedagio' => 30,
        ]));

        $this->assertSame(710.0, $result['valor_recalculado']);
        $this->assertSame(740.0, $result['valor_pagar']);
    }

    public function test_execute_nao_soma_pedagio_quando_ele_ja_esta_no_adiantamento(): void
    {
        $service = new CalcFreteService;

        $result = $service->execute(array_merge($this->basePayload(), [
            'pedagio_no_adiantamento' => true,
        ]));

        $this->assertSame(810.0, $result['valor_pagar']);
    }

    public function test_execute_lanca_erro_quando_valor_final_fica_negativo(): void
    {
        $service = new CalcFreteService;

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('O peso de chegada informado resulta em um valor negativo!');

        $service->execute(array_merge($this->basePayload(), [
            'aplicar_quebra' => true,
            'tipo_quebra' => 'T',
            'peso_carga' => 1000,
            'peso_chegada' => 0,
            'valor_mercadoria' => 5000,
            'valor_frete' => 200,
            'valor_acrescimo' => 0,
            'valor_adiantamentos' => 0,
            'valor_pedagio' => 0,
            'gris' => 0,
            'irrf' => 0,
            'inss' => 0,
            'sest' => 0,
            'icms' => 0,
            'taxa' => 0,
            'outros' => 0,
        ]));
    }

    public function test_execute_lanca_erro_quando_peso_carga_for_zero(): void
    {
        $service = new CalcFreteService;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('O peso de carga deve ser maior que zero.');

        $service->execute(array_merge($this->basePayload(), [
            'peso_carga' => 0,
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function basePayload(): array
    {
        return [
            'aplicar_quebra' => false,
            'recalcular_frete' => false,
            'tolerancia' => 0,
            'tipo_quebra' => 'P',
            'ppt_motorista' => 0,
            'valor_frete' => 1000,
            'valor_acrescimo' => 50,
            'gris' => 10,
            'irrf' => 20,
            'inss' => 30,
            'sest' => 40,
            'icms' => 15,
            'taxa' => 25,
            'peso_carga' => 1000,
            'peso_chegada' => 1000,
            'valor_mercadoria' => 5000,
            'valor_adiantamentos' => 100,
            'valor_pedagio' => 30,
            'valor_estadia' => 0,
            'outros' => 0,
            'pedagio_no_adiantamento' => false,
        ];
    }
}
