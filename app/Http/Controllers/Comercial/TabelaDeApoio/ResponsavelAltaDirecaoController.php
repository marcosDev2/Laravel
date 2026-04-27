<?php

namespace App\Http\Controllers\Comercial\TabelaDeApoio;

use App\Actions\Comercial\TabelaDeApoio\ResponsavelAltaDirecao\CreateResponsavelAltaDirecaoAction;
use App\Actions\Comercial\TabelaDeApoio\ResponsavelAltaDirecao\DeleteResponsavelAltaDirecaoAction;
use App\Actions\Comercial\TabelaDeApoio\ResponsavelAltaDirecao\ListResponsavelAltaDirecaoAction;
use App\Actions\Comercial\TabelaDeApoio\ResponsavelAltaDirecao\ShowResponsavelAltaDirecaoAction;
use App\Actions\Comercial\TabelaDeApoio\ResponsavelAltaDirecao\UpdateResponsavelAltaDirecaoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\TabelaDeApoio\ResponsavelAltaDirecao\StoreResponsavelAltaDirecaoRequest;
use App\Http\Requests\Comercial\TabelaDeApoio\ResponsavelAltaDirecao\UpdateResponsavelAltaDirecaoRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResponsavelAltaDirecaoController extends Controller
{
    public function __construct(
        private readonly ListResponsavelAltaDirecaoAction $listAction,
        private readonly ShowResponsavelAltaDirecaoAction $showAction,
        private readonly CreateResponsavelAltaDirecaoAction $createAction,
        private readonly UpdateResponsavelAltaDirecaoAction $updateAction,
        private readonly DeleteResponsavelAltaDirecaoAction $deleteAction
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return PaginatedResponse::make($this->listAction->execute($request->all()));
    }

    public function show(string $uuid): JsonResponse
    {
        return response()->json($this->showAction->execute($uuid));
    }

    public function store(StoreResponsavelAltaDirecaoRequest $request): JsonResponse
    {
        try {
            return response()->json(
                $this->createAction->execute($request->validated()),
                Response::HTTP_CREATED
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(UpdateResponsavelAltaDirecaoRequest $request, string $uuid): JsonResponse
    {
        try {
            return response()->json($this->updateAction->execute($uuid, $request->validated()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        $this->deleteAction->execute($uuid);

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
