<?php

namespace App\Http\Controllers\Posto;

use App\Actions\Posto\ConsultaLancamentoAction;
use App\Actions\Shared\Lancamento\ListLancamentoLogsAction;
use App\Actions\Shared\Lancamento\ShowLancamentoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Posto\ConsultaLancamentoRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ConsultaLancamentoController extends Controller
{
    public function __construct(
        private readonly ConsultaLancamentoAction $action,
        private readonly ShowLancamentoAction $showAction,
        private readonly ListLancamentoLogsAction $listLogsAction
    ) {}

    public function index(ConsultaLancamentoRequest $request): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);

        return response()->json($this->action->execute($postoPessoaUuid, $request->validated()));
    }

    public function resumo(ConsultaLancamentoRequest $request): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);

        return response()->json($this->action->resumo($postoPessoaUuid, $request->validated()));
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);

        return response()->json($this->showAction->execute($uuid, $postoPessoaUuid));
    }

    public function logs(Request $request, string $uuid): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);

        return response()->json($this->listLogsAction->execute($uuid, $postoPessoaUuid));
    }

    private function resolvePostoContext(Request $request): string
    {
        $user = $request->user();

        if ($user === null) {
            throw new HttpException(401, 'Unauthenticated.');
        }

        $token = $user->currentAccessToken();

        if (
            $token === null
            || $token->contexto_tipo_pessoa !== 'posto'
            || blank($token->contexto_pessoa_uuid)
        ) {
            throw new HttpException(403, 'Selecione um contexto de posto antes de continuar.');
        }

        return (string) $token->contexto_pessoa_uuid;
    }
}
