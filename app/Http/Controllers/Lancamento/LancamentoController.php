<?php

namespace App\Http\Controllers\Lancamento;

use App\Actions\Lancamento\CancelarLancamentoAction;
use App\Actions\Lancamento\ConsumirLancamentosAction;
use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use App\Actions\Lancamento\EditarLancamentoAction;
use App\Actions\Lancamento\GerarLancamentosAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lancamento\AnexarArquivosLancamentoRequest;
use App\Http\Requests\Lancamento\CancelarLancamentoRequest;
use App\Http\Requests\Lancamento\EditarLancamentoRequest;
use App\Http\Requests\Lancamento\GerarLancamentoRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class LancamentoController extends Controller
{
    public function __construct(
        private readonly GerarLancamentosAction $action,
        private readonly ConsumirLancamentosAction $consumirAction,
        private readonly CancelarLancamentoAction $cancelAction,
        private readonly EditarLancamentoAction $editarAction,
    ) {}

    public function store(GerarLancamentoRequest $request): JsonResponse
    {
        return response()->json($this->action->execute(
            $request->validated(),
            $request->file('arquivos', [])
        ), 201);
    }

    public function anexarArquivos(AnexarArquivosLancamentoRequest $request): JsonResponse
    {
        try {
            return response()->json($this->consumirAction->execute(new ConsumoLancamentoData(
                lancamentoItemUuid: (string) $request->input('lancamento_item_uuid'),
                pesoChegada: $request->validated('peso_chegada'),
                usuarioUuid: $request->user()?->uuid,
                arquivos: $request->file('arquivos', []),
            )), 201);
        } catch (Throwable $exception) {
            if ($exception instanceof HttpException) {
                throw $exception;
            }

            throw new HttpException(422, $exception->getMessage(), $exception);
        }
    }

    public function cancelar(CancelarLancamentoRequest $request, string $lancamentoItemUuid): JsonResponse
    {
        return response()->json($this->cancelAction->execute(
            $lancamentoItemUuid,
            $request->validated()['motivo_reprovacao_uuid'] ?? null
        ));
    }

    public function editar(EditarLancamentoRequest $request, string $lancamentoItemUuid): JsonResponse
    {
        return response()->json($this->editarAction->execute(
            $lancamentoItemUuid,
            (string) $request->user()->currentAccessToken()->contexto_pessoa_uuid,
            $request->validated(),
            $request->file('arquivos', [])
        ));
    }
}
