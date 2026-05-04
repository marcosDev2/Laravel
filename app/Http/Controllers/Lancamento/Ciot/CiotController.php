<?php

namespace App\Http\Controllers\Lancamento\Ciot;

use App\Actions\Lancamento\Produtos\Ciot\CancelCiotAction;
use App\Actions\Lancamento\Produtos\Ciot\CloseCiotAction;
use App\Actions\Lancamento\Produtos\Ciot\GerarLancamentoCiotAction;
use App\Actions\Lancamento\Produtos\Ciot\ShowCiotAction;
use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\Http\Controllers\Controller;
use App\Http\Middleware\IntegracaoAcessoAuthenticate;
use App\Http\Requests\Lancamento\Ciot\CancelCiotRequest;
use App\Http\Requests\Lancamento\Ciot\CloseCiotRequest;
use App\Http\Requests\Lancamento\Ciot\EmitCiotRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CiotController extends Controller
{
    public function __construct(
        private readonly GerarLancamentoCiotAction $action,
        private readonly ShowCiotAction $showAction,
        private readonly CancelCiotAction $cancelAction,
        private readonly CloseCiotAction $closeAction,
    ) {
    }

    public function store(EmitCiotRequest $request)
    {
        $context = $request->attributes->get(IntegracaoAcessoAuthenticate::REQUEST_ATTRIBUTE);

        if (! $context instanceof CiotAuthContext) {
            throw new HttpException(401, 'Token invalido.');
        }

        return response()->json($this->action->execute($request->validated(), $context), 201);
    }

    public function show(string $ciot_numero)
    {
        $context = request()->attributes->get(IntegracaoAcessoAuthenticate::REQUEST_ATTRIBUTE);

        if (! $context instanceof CiotAuthContext) {
            throw new HttpException(401, 'Token invalido.');
        }

        return response()->json($this->showAction->execute($ciot_numero, $context));
    }

    public function cancel(CancelCiotRequest $request, string $ciot_numero)
    {
        $context = $request->attributes->get(IntegracaoAcessoAuthenticate::REQUEST_ATTRIBUTE);

        if (! $context instanceof CiotAuthContext) {
            throw new HttpException(401, 'Token invalido.');
        }

        return response()->json($this->cancelAction->execute($ciot_numero, $request->validated(), $context));
    }

    public function close(CloseCiotRequest $request, string $ciot_numero)
    {
        $context = $request->attributes->get(IntegracaoAcessoAuthenticate::REQUEST_ATTRIBUTE);

        if (! $context instanceof CiotAuthContext) {
            throw new HttpException(401, 'Token invalido.');
        }

        return response()->json($this->closeAction->execute($ciot_numero, $request->validated(), $context));
    }
}
