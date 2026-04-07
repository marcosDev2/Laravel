<?php

namespace App\Http\Controllers\Comercial\TabelaDeApoio;

use App\Actions\Comercial\TabelaDeApoio\CategoriaProdutoServico\CreateCategoriaProdutoServicoAction;
use App\Actions\Comercial\TabelaDeApoio\CategoriaProdutoServico\DeleteCategoriaProdutoServicoAction;
use App\Actions\Comercial\TabelaDeApoio\CategoriaProdutoServico\ListCategoriaProdutoServicoAction;
use App\Actions\Comercial\TabelaDeApoio\CategoriaProdutoServico\ShowCategoriaProdutoServicoAction;
use App\Actions\Comercial\TabelaDeApoio\CategoriaProdutoServico\UpdateCategoriaProdutoServicoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\TabelaDeApoio\CategoriaProdutoServico\StoreCategoriaProdutoServicoRequest;
use App\Http\Requests\Comercial\TabelaDeApoio\CategoriaProdutoServico\UpdateCategoriaProdutoServicoRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CategoriaProdutoServicoController extends Controller
{
    public function __construct(
        private readonly ListCategoriaProdutoServicoAction $listAction,
        private readonly ShowCategoriaProdutoServicoAction $showAction,
        private readonly CreateCategoriaProdutoServicoAction $createAction,
        private readonly UpdateCategoriaProdutoServicoAction $updateAction,
        private readonly DeleteCategoriaProdutoServicoAction $deleteAction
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

    public function store(StoreCategoriaProdutoServicoRequest $request): JsonResponse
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

    public function update(UpdateCategoriaProdutoServicoRequest $request, string $uuid): JsonResponse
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
