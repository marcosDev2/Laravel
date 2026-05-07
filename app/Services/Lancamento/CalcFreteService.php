<?php

namespace App\Services\Lancamento;

use DomainException;
use InvalidArgumentException;

class CalcFreteService
{
    /**
     * @param  array<string, mixed>  $input
     * @return array{valor_recalculado:float,valor_quebra:float,valor_pagar:float,total_desconto:float}
     */
    public function execute(array $input): array
    {
        $pesoCarga = $this->float($input, 'peso_carga');

        if ($pesoCarga <= 0) {
            throw new InvalidArgumentException('O peso de carga deve ser maior que zero.');
        }

        $valorFrete = $this->float($input, 'valor_frete');
        $valorAcrescimo = $this->float($input, 'valor_acrescimo');
        $valorAdiantamentos = $this->float($input, 'valor_adiantamentos');
        $pesoChegada = $this->float($input, 'peso_chegada');
        $tolerancia = $this->float($input, 'tolerancia');
        $valorMercadoria = $this->float($input, 'valor_mercadoria');
        $valorPedagio = $this->float($input, 'valor_pedagio');

        $totalDescontos = $this->round2(
            $this->float($input, 'inss')
            + $this->float($input, 'irrf')
            + $this->float($input, 'sest')
            + $this->float($input, 'taxa')
            + $this->float($input, 'gris')
            + $this->float($input, 'icms')
            + $this->float($input, 'outros')
        );

        $valorSd = $this->round2($valorFrete + $valorAcrescimo - ($totalDescontos + $valorAdiantamentos));

        // Mantido para preservar a mesma sequencia do legado, embora nao participe da saida final.
        $valorAds = $this->round2($valorFrete + $valorAcrescimo - ($totalDescontos + $valorSd));
        unset($valorAds);

        $difPeso = $this->round2($pesoCarga - $pesoChegada);

        $valorQuebra = 0.0;

        if ($this->bool($input, 'aplicar_quebra')) {
            $pesoLimQuebra = $pesoCarga * ($tolerancia / 100);
            $valorKgMercadoria = $valorMercadoria / $pesoCarga;
            $perdaMercadoria = $this->round2($difPeso - $pesoLimQuebra);

            if ($perdaMercadoria > 0) {
                $tipoQuebra = strtoupper(trim($this->string($input, 'tipo_quebra')));

                if ($tipoQuebra === 'P') {
                    $valorQuebra = $this->round2($this->floor2($valorKgMercadoria * $perdaMercadoria));
                } else {
                    $valorQuebra = $this->round2($this->floor2($valorKgMercadoria * $difPeso));
                }
            }
        }

        $valorRecalculado = $valorSd;

        if ($this->bool($input, 'recalcular_frete')) {
            $valorDifFrete = 0.0;

            if ($pesoChegada <= $pesoCarga) {
                $pptMotoNovo = $this->round2($valorFrete / ($pesoCarga / 1000));
                $valorDifFrete = $this->round2(($pptMotoNovo * $difPeso) / 1000);
            }

            $valorRecalculado = $this->round2($valorSd - $valorDifFrete);
        }

        $valorPagar = $this->floor2($valorRecalculado - $valorQuebra);

        if (! $this->bool($input, 'pedagio_no_adiantamento')) {
            $valorPagar += $valorPedagio;
        }

        if ($valorPagar <= 0) {
            throw new DomainException('O peso de chegada informado resulta em um valor negativo!');
        }

        return [
            'valor_recalculado' => $valorRecalculado,
            'valor_quebra' => $valorQuebra,
            'valor_pagar' => $this->round2($valorPagar),
            'total_desconto' => $this->round2($totalDescontos + $valorAdiantamentos),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function float(array $input, string $key): float
    {
        if (! array_key_exists($key, $input) || ! is_numeric($input[$key])) {
            throw new InvalidArgumentException(sprintf('O campo %s deve ser numerico.', $key));
        }

        return (float) $input[$key];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function bool(array $input, string $key): bool
    {
        return (bool) ($input[$key] ?? false);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function string(array $input, string $key): string
    {
        return (string) ($input[$key] ?? '');
    }

    private function round2(float $value): float
    {
        return round($value, 2);
    }

    private function floor2(float $value): float
    {
        return floor($value * 100) / 100;
    }
}
