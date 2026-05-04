<?php

namespace App\Services\Lancamento\Ciot\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CiotCancellationDeadlineValidator
{
    public function validate(
        int $tipoViagem,
        ?string $dataInicio,
        ?string $dataFim,
        ?CarbonInterface $emitidoEm,
        ?CarbonInterface $requestedAt = null,
    ): void {
        $timezone = (string) config('app.timezone', 'UTC');
        $agora = $requestedAt?->copy()->setTimezone($timezone) ?? now($timezone);

        if ($tipoViagem === 1) {
            $this->validateTipoUm($dataInicio, $dataFim, $agora, $timezone);

            return;
        }

        if ($tipoViagem === 3) {
            $this->validateTipoTres($emitidoEm, $agora, $timezone);

            return;
        }

        throw new HttpException(422, 'Status atual nao permite cancelamento.');
    }

    private function validateTipoUm(?string $dataInicio, ?string $dataFim, CarbonInterface $agora, string $timezone): void
    {
        if (! is_string($dataInicio) || trim($dataInicio) === '' || ! is_string($dataFim) || trim($dataFim) === '') {
            throw new HttpException(422, 'Nao foi possivel validar o prazo de cancelamento do CIOT.');
        }

        try {
            $inicio = Carbon::createFromFormat('Y-m-d', $dataInicio, $timezone)->startOfDay();
            $fim = Carbon::createFromFormat('Y-m-d', $dataFim, $timezone)->endOfDay();
        } catch (\Throwable) {
            throw new HttpException(422, 'Nao foi possivel validar o prazo de cancelamento do CIOT.');
        }

        if ($fim->lt($inicio)) {
            throw new HttpException(422, 'Nao foi possivel validar o prazo de cancelamento do CIOT.');
        }

        $duracaoSegundos = $inicio->diffInSeconds($fim);
        $limite = $inicio->copy()->addSeconds((int) floor($duracaoSegundos * 0.2));

        if ($agora->gt($limite)) {
            throw new HttpException(422, 'Prazo de cancelamento do CIOT expirado.');
        }
    }

    private function validateTipoTres(?CarbonInterface $emitidoEm, CarbonInterface $agora, string $timezone): void
    {
        if (! $emitidoEm instanceof CarbonInterface) {
            throw new HttpException(422, 'Nao foi possivel validar o prazo de cancelamento do CIOT.');
        }

        $limite = $emitidoEm->copy()->setTimezone($timezone)->addDays(5);

        if ($agora->gt($limite)) {
            throw new HttpException(422, 'Prazo de cancelamento do CIOT expirado.');
        }
    }
}
