<?php

namespace App\Http\Controllers\Autorizacao;

use App\Actions\Autorizacao\GrupoEmpresarialGrupo\CreateGrupoEmpresarialGrupoAction;
use App\Actions\Autorizacao\GrupoEmpresarialGrupo\DeleteGrupoEmpresarialGrupoAction;
use App\Actions\Autorizacao\GrupoEmpresarialGrupo\SyncEmpresasAction;
use App\Actions\Autorizacao\GrupoEmpresarialGrupo\UpdateGrupoEmpresarialGrupoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo\ListEmpresasPorGruposEmpresariaisRequest;
use App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo\ListEmpresasDisponiveisRequest;
use App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo\StoreGrupoEmpresarialGrupoRequest;
use App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo\SyncEmpresasRequest;
use App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo\UpdateGrupoEmpresarialGrupoRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Autorizacao\GrupoEmpresarialGrupoRepository;
use App\Repositories\Crm\EmpresaRepository;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class GrupoEmpresarialGrupoController extends Controller
{
    public function __construct(
        private readonly GrupoEmpresarialGrupoRepository $repository,
        private readonly EmpresaRepository $empresaRepository,
        private readonly CreateGrupoEmpresarialGrupoAction $createAction,
        private readonly UpdateGrupoEmpresarialGrupoAction $updateAction,
        private readonly DeleteGrupoEmpresarialGrupoAction $deleteAction,
        private readonly SyncEmpresasAction $syncEmpresasAction,
    ) {
    }

    public function index(): JsonResponse
    {
        $perPage = (int) request()->query('per_page', 15);
        $filters = request()->only(['nome']);
        return PaginatedResponse::make($this->repository->paginate($perPage, $filters));
    }

    public function lista(): JsonResponse
    {
        return response()->json($this->repository->listOptions());
    }

    public function listaTiposPessoaPermitido(): JsonResponse
    {
        return response()->json($this->repository->listTipoPessoaPermitidoOptions());
    }

    public function listaEmpresasDisponiveis(
        string $tipoUuid,
        ListEmpresasDisponiveisRequest $request,
    ): JsonResponse {
        $data = $request->validated();

        return response()->json(
            $this->repository->listEmpresaOptionsByTipo(
                $tipoUuid,
                $data['q'] ?? null,
                $data['grupo_uuid'] ?? null,
            )
        );
    }

    public function show(string $id): JsonResponse
    {
        return DataResponse::make($this->repository->findByIdWithEmpresas($id));
    }

    public function store(StoreGrupoEmpresarialGrupoRequest $request): JsonResponse
    {
        $grupo = $this->createAction->execute($request->validated());
        return response()->json($grupo, Response::HTTP_CREATED);
    }

    public function update(string $id, UpdateGrupoEmpresarialGrupoRequest $request): JsonResponse
    {
        $grupo = $this->updateAction->execute($id, $request->validated());
        return DataResponse::make($this->repository->findByIdWithEmpresas($grupo->uuid));
    }

    public function destroy(string $id): JsonResponse
    {
        $this->deleteAction->execute($id);
        return response()->json(['message' => 'Grupo empresarial removido com sucesso.']);
    }


    public function syncEmpresas(string $id, SyncEmpresasRequest $request): JsonResponse
    {
        $result = $this->syncEmpresasAction->execute($id, $request->validated()['pessoa_uuids']);
        return DataResponse::make($result);
    }

    public function empresasPorGruposEmpresariais(ListEmpresasPorGruposEmpresariaisRequest $request): JsonResponse
    {
        $grupoUuids = $request->validated()['grupo_uuids'];
        $user = $request->user();

        return DataResponse::make(
            $user ? $this->empresaRepository->listEmpresasForGruposEmpresariaisForUser($user, $grupoUuids) : $this->empresaRepository->listEmpresasForGruposEmpresariais($grupoUuids)
        );
    }
}
