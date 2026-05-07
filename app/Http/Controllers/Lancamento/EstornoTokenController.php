<?php

namespace App\Http\Controllers\Lancamento;

use App\Actions\Lancamento\Estorno\ConfirmarEstornoTokenAction;
use App\Actions\Lancamento\Estorno\SolicitarEstornoTokenAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lancamento\ConfirmarEstornoTokenRequest;
use App\Http\Requests\Lancamento\SolicitarEstornoTokenRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EstornoTokenController extends Controller
{
    public function __construct(
        private readonly SolicitarEstornoTokenAction $solicitarAction,
        private readonly ConfirmarEstornoTokenAction $confirmarAction,
    ) {
    }

    public function store(SolicitarEstornoTokenRequest $request): JsonResponse
    {
        return response()->json($this->solicitarAction->execute(
            $request->validated(),
            $this->resolvePostoContext($request),
            $request->user()?->uuid,
        ));
    }

    public function confirm(ConfirmarEstornoTokenRequest $request): JsonResponse
    {
        return response()->json($this->confirmarAction->execute(
            $request->validated(),
            $this->resolvePostoContext($request),
            $request->user()?->uuid,
        ));
    }

    private function resolvePostoContext(Request $request): string
    {
        $user = $request->user();

        if ($user === null) {
            throw new HttpException(401, 'Unauthenticated.');
        }

        $token = $user->currentAccessToken();

        if ($token === null || $token->contexto_tipo_pessoa !== 'posto' || blank($token->contexto_pessoa_uuid)) {
            throw new HttpException(403, 'Selecione um contexto de posto antes de continuar.');
        }

        return (string) $token->contexto_pessoa_uuid;
    }
}
