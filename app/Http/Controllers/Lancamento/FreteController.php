<?php

namespace App\Http\Controllers\Lancamento;

use App\Actions\Lancamento\Frete\CreateLancamentoFreteAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lancamento\Frete\StoreLancamentoFreteRequest;

class FreteController extends Controller
{
    public function __construct(
        private readonly CreateLancamentoFreteAction $action
    ) {}

    public function store(StoreLancamentoFreteRequest $request)
    {
        $data = $request->validated();
        $data['arquivos'] = $request->file('arquivos', []);

        return response()->json($this->action->execute($data), 201);
    }
}
