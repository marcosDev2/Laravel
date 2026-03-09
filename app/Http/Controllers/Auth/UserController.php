<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\User\CreateUserAction;
use App\Actions\Auth\User\DeleteUserAction;
use App\Actions\Auth\User\SyncGruposPermissaoAction;
use App\Actions\Auth\User\SyncGruposEmpresariaisAction;
use App\Actions\Auth\User\SyncPermissoesNegadasAction;
use App\Actions\Auth\User\SyncPessoasJuridicasNegadasAction;
use App\Actions\Auth\User\UpdateUserAction;
use App\Actions\Auth\User\UpdateUserPasswordAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\User\StoreUserRequest;
use App\Http\Requests\Auth\User\SyncGruposEmpresariaisRequest;
use App\Http\Requests\Auth\User\SyncGruposPermissaoRequest;
use App\Http\Requests\Auth\User\SyncPermissoesNegadasRequest;
use App\Http\Requests\Auth\User\SyncPessoasJuridicasNegadasRequest;
use App\Http\Requests\Auth\User\UpdateUserRequest;
use App\Http\Requests\Auth\User\UpdateUserPasswordRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Auth\UserRepository;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly UserRepository $repository,
        private readonly CreateUserAction $createAction,
        private readonly UpdateUserAction $updateAction,
        private readonly UpdateUserPasswordAction $updatePasswordAction,
        private readonly DeleteUserAction $deleteAction,
        private readonly SyncGruposPermissaoAction $syncGruposAction,
        private readonly SyncPermissoesNegadasAction $syncNegadasAction,
        private readonly SyncGruposEmpresariaisAction $syncGruposEmpresariaisAction,
        private readonly SyncPessoasJuridicasNegadasAction $syncPessoasNegadasAction,
    ) {
    }

    public function index(): JsonResponse
    {
        $perPage = (int) request()->query('per_page', 15);
        $filters = request()->only(['cpf', 'email', 'ativo', 'nome']);

        return PaginatedResponse::make($this->repository->paginate($perPage, $filters));
    }

    public function show(string $id): JsonResponse
    {
        return DataResponse::make($this->repository->findShowPayloadByIdOrFail($id));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->createAction->execute($request->validated());

        return response()->json(
            $this->repository->makeMutationPayload($user),
            Response::HTTP_CREATED
        );
    }

    public function update(string $id, UpdateUserRequest $request): JsonResponse
    {
        $user = $this->updateAction->execute($id, $request->validated());

        return response()->json($this->repository->makeMutationPayload($user));
    }

    public function updatePassword(string $id, UpdateUserPasswordRequest $request): JsonResponse
    {
        $user = $this->updatePasswordAction->execute($id, $request->validated()['password']);

        return response()->json($this->repository->makeMutationPayload($user));
    }

    public function destroy(string $id): JsonResponse
    {
        $this->deleteAction->execute($id);

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function syncGruposPermissao(string $id, SyncGruposPermissaoRequest $request): JsonResponse
    {
        $result = $this->syncGruposAction->execute($id, $request->validated()['grupo_ids']);
        return DataResponse::make($result);
    }


    public function syncPermissoesNegadas(string $id, SyncPermissoesNegadasRequest $request): JsonResponse
    {
        $result = $this->syncNegadasAction->execute($id, $request->validated()['permissao_ids']);
        return DataResponse::make($result);
    }


    public function syncGruposEmpresariais(string $id, SyncGruposEmpresariaisRequest $request): JsonResponse
    {
        $result = $this->syncGruposEmpresariaisAction->execute($id, $request->validated()['grupo_ids']);
        return DataResponse::make($result);
    }


    public function syncPessoasJuridicasNegadas(string $id, SyncPessoasJuridicasNegadasRequest $request): JsonResponse
    {
        $result = $this->syncPessoasNegadasAction->execute($id, $request->validated()['pessoa_uuids']);
        return DataResponse::make($result);
    }


    public function empresarial(string $id): JsonResponse
    {
        $user = $this->repository->findByIdOrFail($id);

        return response()->json([
            'grupos_empresariais' => $user->gruposEmpresariais->map(fn($g) => [
                'uuid' => $g->uuid,
                'nome' => $g->nome,
            ])->values(),
            'pessoas_juridicas_negadas' => $user->pessoasJuridicasNegadas->map(fn($p) => [
                'uuid' => $p->uuid,
                'pessoa_uuid' => $p->pessoa_uuid,
            ])->values(),
        ]);
    }


    public function permissoes(string $id): JsonResponse
    {
        $user = $this->repository->findByIdOrFail($id);

        $permissoesGrupos = $user->gruposPermissao()
            ->with('permissoes')
            ->get()
            ->pluck('permissoes')
            ->flatten()
            ->unique('uuid');

        $negadas = $user->permissoesNegadas()->get();
        $negadasIds = $negadas->pluck('uuid')->toArray();

        $permissoesEfetivas = $permissoesGrupos
            ->reject(fn($p) => in_array($p->uuid, $negadasIds))
            ->values()
            ->map(fn($p) => [
                'uuid' => $p->uuid,
                'base' => $p->base,
                'metodo' => $p->metodo,
                'campo' => $p->campo,
            ]);

        $designsGrupos = $user->gruposPermissao()
            ->with('permissoesDesign')
            ->get()
            ->pluck('permissoesDesign')
            ->flatten()
            ->unique('uuid');

        $designsNegadas = $user->permissoesDesignNegadas()->get();
        $designsNegadasIds = $designsNegadas->pluck('uuid')->toArray();

        $designsEfetivas = $designsGrupos
            ->reject(fn($d) => in_array($d->uuid, $designsNegadasIds))
            ->values()
            ->map(fn($d) => [
                'uuid' => $d->uuid,
                'slug' => $d->slug,
                'modulo' => $d->modulo,
            ]);

        return response()->json([
            'grupos' => $user->gruposPermissao->map(fn($g) => [
                'uuid' => $g->uuid,
                'grupo_nome' => $g->grupo_nome,
            ])->values(),
            'permissoes' => $permissoesEfetivas,
            'negadas' => $negadas->map(fn($p) => [
                'uuid' => $p->uuid,
                'base' => $p->base,
                'metodo' => $p->metodo,
                'campo' => $p->campo,
            ])->values(),
            'designs' => $designsEfetivas,
            'designs_negadas' => $designsNegadas->map(fn($d) => [
                'uuid' => $d->uuid,
                'slug' => $d->slug,
                'modulo' => $d->modulo,
            ])->values(),
        ]);
    }

}
