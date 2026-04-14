<?php

namespace App\Http\Controllers\Comercial;

use App\Actions\Comercial\SocioDocumento\ListSocioDocumentoAction;
use App\Actions\Comercial\SocioDocumento\UpsertSocioDocumentoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\SocioDocumento\UpsertSocioDocumentoRequest;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class SocioDocumentoController extends Controller
{
    public function __construct(
        private readonly ListSocioDocumentoAction $listAction,
        private readonly UpsertSocioDocumentoAction $upsertAction
    ) {
    }

    public function index(string $socio_uuid): JsonResponse
    {
        try {
            return response()->json($this->listAction->execute($socio_uuid));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function upsert(UpsertSocioDocumentoRequest $request, string $socio_uuid): JsonResponse
    {
        try {
            return response()->json($this->upsertAction->execute($socio_uuid, $request->validated()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
