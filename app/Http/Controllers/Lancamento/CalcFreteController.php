<?php

namespace App\Http\Controllers\Lancamento;

use App\Actions\Lancamento\CalcFrete\CalcularFreteAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lancamento\CalculoFreteRequest;
use Illuminate\Http\JsonResponse;

class CalcFreteController extends Controller
{
    public function __construct(
        private readonly CalcularFreteAction $action,
    ) {
    }

    public function store(CalculoFreteRequest $request): JsonResponse
    {
        return response()->json($this->action->execute($request->validated()));
    }
}
