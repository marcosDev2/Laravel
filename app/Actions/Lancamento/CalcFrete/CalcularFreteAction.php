<?php

namespace App\Actions\Lancamento\CalcFrete;

use App\Services\Lancamento\CalcFreteService;
use DomainException;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CalcularFreteAction
{
    public function __construct(
        private readonly CalcFreteService $service,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{valor_recalculado:float,valor_quebra:float,valor_pagar:float,total_desconto:float}
     */
    public function execute(array $payload): array
    {
        try {
            return $this->service->execute($payload);
        } catch (InvalidArgumentException|DomainException $exception) {
            throw new HttpException(422, $exception->getMessage(), $exception);
        }
    }
}
