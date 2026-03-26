<?php

namespace App\Http\Controllers\Lancamento;

use App\Actions\Lancamento\DocFrete\CreateLancamentoDocFreteAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lancamento\DocFrete\StoreLancamentoDocFreteRequest;

class DocFreteController extends Controller
{
    public function __construct(
        private readonly CreateLancamentoDocFreteAction $action
    ) {}

    public function store(StoreLancamentoDocFreteRequest $request)
    {
        $data = $request->validated();
        $data['arquivos'] = $request->file('arquivos', []);

        return response()->json($this->action->execute($data), 201);
    }
}
