<?php

namespace App\Http\Controllers\Lancamento;

use App\Actions\Lancamento\GerarLancamentosAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lancamento\GerarLancamentoRequest;

class LancamentoController extends Controller
{
    public function __construct(
        private readonly GerarLancamentosAction $action,
    ) {}

    public function store(GerarLancamentoRequest $request)
    {
        return response()->json($this->action->execute(
            $request->validated(),
            $request->file('arquivos', [])
        ), 201);
    }
}
