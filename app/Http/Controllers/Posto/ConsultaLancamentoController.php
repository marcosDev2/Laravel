<?php

namespace App\Http\Controllers\Posto;

use App\Actions\Posto\ConsultaLancamentoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Posto\ConsultaLancamentoRequest;

class ConsultaLancamentoController extends Controller
{
    public function __construct(
        private readonly ConsultaLancamentoAction $action
    ) {}

    public function index(ConsultaLancamentoRequest $request)
    {
        return response()->json($this->action->execute($request->validated()));
    }
}
