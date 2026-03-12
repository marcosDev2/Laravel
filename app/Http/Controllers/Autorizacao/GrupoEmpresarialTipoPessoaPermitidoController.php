<?php

namespace App\Http\Controllers\Autorizacao;

use App\Actions\Autorizacao\GrupoEmpresarialTipoPessoaPermitido\CreateGrupoEmpresarialTipoPessoaPermitidoAction;
use App\Actions\Autorizacao\GrupoEmpresarialTipoPessoaPermitido\DeleteGrupoEmpresarialTipoPessoaPermitidoAction;
use App\Actions\Autorizacao\GrupoEmpresarialTipoPessoaPermitido\UpdateGrupoEmpresarialTipoPessoaPermitidoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Autorizacao\GrupoEmpresarialTipoPessoaPermitido\StoreGrupoEmpresarialTipoPessoaPermitidoRequest;
use App\Http\Requests\Autorizacao\GrupoEmpresarialTipoPessoaPermitido\UpdateGrupoEmpresarialTipoPessoaPermitidoRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Autorizacao\GrupoEmpresarialTipoPessoaPermitidoRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class GrupoEmpresarialTipoPessoaPermitidoController extends Controller
{
    public function __construct(
        private readonly GrupoEmpresarialTipoPessoaPermitidoRepository $repository,
        private readonly CreateGrupoEmpresarialTipoPessoaPermitidoAction $createAction,
        private readonly UpdateGrupoEmpresarialTipoPessoaPermitidoAction $updateAction,
        private readonly DeleteGrupoEmpresarialTipoPessoaPermitidoAction $deleteAction,
    ) {
    }

    public function index(): JsonResponse
    {
        $perPage = (int) request()->query('per_page', 15);
        $filters = request()->only(['q', 'ativo']);

        if (array_key_exists('ativo', $filters)) {
            $filters['ativo'] = filter_var($filters['ativo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        return PaginatedResponse::make($this->repository->paginate($perPage, $filters));
    }

    public function lista(): JsonResponse
    {
        return response()->json($this->repository->listOptions());
    }

    public function listaColunasValidacao(): JsonResponse
    {
        return response()->json($this->repository->listColunaValidacaoOptions());
    }

    public function show(string $id): JsonResponse
    {
        return DataResponse::make($this->repository->findFormattedByIdOrFail($id));
    }

    public function store(StoreGrupoEmpresarialTipoPessoaPermitidoRequest $request): JsonResponse
    {
        $tipo = $this->createAction->execute($request->validated());

        return DataResponse::make(
            $this->repository->findFormattedByIdOrFail($tipo->uuid),
            Response::HTTP_CREATED
        );
    }

    public function update(string $id, UpdateGrupoEmpresarialTipoPessoaPermitidoRequest $request): JsonResponse
    {
        try {
            $tipo = $this->updateAction->execute($id, $request->validated());
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return DataResponse::make($this->repository->findFormattedByIdOrFail($tipo->uuid));
    }

    public function destroy(string $id): JsonResponse
    {
        $this->deleteAction->execute($id);

        return response()->json(['message' => 'Tipo permitido inativado com sucesso.']);
    }
}
