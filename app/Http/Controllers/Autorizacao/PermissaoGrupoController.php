<?php

namespace App\Http\Controllers\Autorizacao;

use App\Actions\Autorizacao\PermissaoGrupo\CreatePermissaoGrupoAction;
use App\Actions\Autorizacao\PermissaoGrupo\DeletePermissaoGrupoAction;
use App\Actions\Autorizacao\PermissaoGrupo\PreviewPermissoesAction;
use App\Actions\Autorizacao\PermissaoGrupo\SyncPermissoesAction;
use App\Actions\Autorizacao\PermissaoGrupo\SyncPermissoesDesignAction;
use App\Actions\Autorizacao\PermissaoGrupo\UpdatePermissaoGrupoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Autorizacao\PermissaoGrupo\PreviewPermissoesRequest;
use App\Http\Requests\Autorizacao\PermissaoGrupo\StorePermissaoGrupoRequest;
use App\Http\Requests\Autorizacao\PermissaoGrupo\SyncPermissoesDesignRequest;
use App\Http\Requests\Autorizacao\PermissaoGrupo\SyncPermissoesRequest;
use App\Http\Requests\Autorizacao\PermissaoGrupo\UpdatePermissaoGrupoRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Autorizacao\PermissaoGrupoRepository;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PermissaoGrupoController extends Controller
{
    public function __construct(
        private readonly PermissaoGrupoRepository $repository,
        private readonly CreatePermissaoGrupoAction $createAction,
        private readonly UpdatePermissaoGrupoAction $updateAction,
        private readonly DeletePermissaoGrupoAction $deleteAction,
        private readonly PreviewPermissoesAction $previewPermissoesAction,
        private readonly SyncPermissoesAction $syncPermissoesAction,
        private readonly SyncPermissoesDesignAction $syncPermissoesDesignAction,
    ) {}

    public function index(): JsonResponse
    {
        $perPage = (int) request()->query('per_page', 15);
        $filters = request()->only(['grupo_nome']);

        return PaginatedResponse::make($this->repository->paginate($perPage, $filters));
    }

    public function lista(): JsonResponse
    {
        return response()->json($this->repository->listOptions());
    }

    public function previewPermissoes(PreviewPermissoesRequest $request): JsonResponse
    {
        return response()->json(
            $this->previewPermissoesAction->execute($request->validated()['grupo_ids'])
        );
    }

    public function show(string $id): JsonResponse
    {
        return DataResponse::make($this->repository->findByIdWithPermissoes($id));
    }

    public function store(StorePermissaoGrupoRequest $request): JsonResponse
    {
        $grupo = $this->createAction->execute($request->validated());

        return response()->json($grupo, Response::HTTP_CREATED);
    }

    public function update(string $id, UpdatePermissaoGrupoRequest $request): JsonResponse
    {
        $grupo = $this->updateAction->execute($id, $request->validated());

        return response()->json($grupo);
    }

    public function destroy(string $id): JsonResponse
    {
        $this->deleteAction->execute($id);

        return response()->json(['message' => 'Grupo de permissão removido com sucesso.']);
    }

    public function syncPermissoes(string $id, SyncPermissoesRequest $request): JsonResponse
    {
        $result = $this->syncPermissoesAction->execute($id, $request->validated()['permissao_ids']);

        return DataResponse::make($result);
    }

    public function showPermissoes(string $id): JsonResponse
    {
        return DataResponse::make($this->repository->findByIdWithPermissoes($id));
    }

    public function syncPermissoesDesign(string $id, SyncPermissoesDesignRequest $request): JsonResponse
    {
        $result = $this->syncPermissoesDesignAction->execute($id, $request->validated()['permissao_design_ids']);

        return DataResponse::make($result);
    }
}
