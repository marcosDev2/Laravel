<?php

namespace App\Http\Controllers\Controladoria\Financeiro\Relatorios;

use App\Actions\Controladoria\Financeiro\Relatorios\RelatorioFluxoDiarioAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Controladoria\Financeiro\Relatorios\RelatorioFluxoDiarioRequest;
use Illuminate\Http\JsonResponse;

class FinanceiroRelatorioController extends Controller
{
    public function __construct(private readonly RelatorioFluxoDiarioAction $relatorioFluxoDiarioAction)
    {
    }

    public function fluxoDiario(RelatorioFluxoDiarioRequest $request): JsonResponse
    {
        $payload = $this->relatorioFluxoDiarioAction->execute($request->validated());

        return response()->json($payload);
    }
}
