<?php

namespace App\Http\Controllers\Comercial;

use App\Actions\Comercial\Pessoa\UpsertPessoaSociosAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\Pessoa\UpsertPessoaSociosRequest;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PessoaSocioController extends Controller
{
    public function __construct(private readonly UpsertPessoaSociosAction $action)
    {
    }

    public function upsert(UpsertPessoaSociosRequest $request, string $pessoa_uuid): JsonResponse
    {
        try {
            return response()->json($this->action->execute($pessoa_uuid, $request->validated()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
