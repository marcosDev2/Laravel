<?php

namespace App\Http\Controllers\Autorizacao;

use App\Actions\Autorizacao\PermissaoDesign\CreatePermissaoDesignAction;
use App\Actions\Autorizacao\PermissaoDesign\DeletePermissaoDesignAction;
use App\Actions\Autorizacao\PermissaoDesign\SyncGruposPermissaoDesignAction;
use App\Actions\Autorizacao\PermissaoDesign\UpdatePermissaoDesignAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Autorizacao\PermissaoDesign\StorePermissaoDesignRequest;
use App\Http\Requests\Autorizacao\PermissaoDesign\SyncGruposPermissaoDesignRequest;
use App\Http\Requests\Autorizacao\PermissaoDesign\UpdatePermissaoDesignRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Autorizacao\PermissaoDesignRepository;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PermissaoDesignController extends Controller
{
    public function __construct(
        private readonly PermissaoDesignRepository $repository,
        private readonly CreatePermissaoDesignAction $createAction,
        private readonly UpdatePermissaoDesignAction $updateAction,
        private readonly DeletePermissaoDesignAction $deleteAction,
        private readonly SyncGruposPermissaoDesignAction $syncGruposAction,
    ) {
    }

    public function index(): JsonResponse
    {
        $perPage = (int) request()->query('per_page', 15);
        $filters = request()->only(['slug', 'modulo']);
        return PaginatedResponse::make($this->repository->paginate($perPage, $filters));
    }

    public function show(string $id): JsonResponse
    {
        return DataResponse::make($this->repository->findByIdOrFail($id));
    }

    public function store(StorePermissaoDesignRequest $request): JsonResponse
    {
        $design = $this->createAction->execute($request->validated());
        return response()->json($design, Response::HTTP_CREATED);
    }

    public function update(string $id, UpdatePermissaoDesignRequest $request): JsonResponse
    {
        $design = $this->updateAction->execute($id, $request->validated());
        return response()->json($design);
    }

    public function destroy(string $id): JsonResponse
    {
        $this->deleteAction->execute($id);
        return response()->json(['message' => 'Permissão de design removida com sucesso.']);
    }

    public function syncGrupos(string $id, SyncGruposPermissaoDesignRequest $request): JsonResponse
    {
        $result = $this->syncGruposAction->execute($id, $request->validated('grupo_uuids'));
        return response()->json($result);
    }
}
