<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\User\CreateUserAction;
use App\Actions\Auth\User\DeleteUserAction;
use App\Actions\Auth\User\SyncGruposEmpresariaisAction;
use App\Actions\Auth\User\SyncGruposPermissaoAction;
use App\Actions\Auth\User\SyncPermissoesNegadasAction;
use App\Actions\Auth\User\SyncPessoasJuridicasNegadasAction;
use App\Actions\Auth\User\UpdateUserAction;
use App\Actions\Auth\User\UpdateUserPasswordAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\User\ListEmpresasPorGruposEmpresariaisRequest;
use App\Http\Requests\Auth\User\StoreUserRequest;
use App\Http\Requests\Auth\User\SyncGruposEmpresariaisRequest;
use App\Http\Requests\Auth\User\SyncGruposPermissaoRequest;
use App\Http\Requests\Auth\User\SyncPermissoesNegadasRequest;
use App\Http\Requests\Auth\User\SyncPessoasJuridicasNegadasRequest;
use App\Http\Requests\Auth\User\UpdateUserPasswordRequest;
use App\Http\Requests\Auth\User\UpdateUserRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Auth\UserRepository;
use App\Repositories\Crm\EmpresaRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly UserRepository $repository,
        private readonly EmpresaRepository $empresaRepository,
        private readonly CreateUserAction $createAction,
        private readonly UpdateUserAction $updateAction,
        private readonly UpdateUserPasswordAction $updatePasswordAction,
        private readonly DeleteUserAction $deleteAction,
        private readonly SyncGruposPermissaoAction $syncGruposAction,
        private readonly SyncPermissoesNegadasAction $syncNegadasAction,
        private readonly SyncGruposEmpresariaisAction $syncGruposEmpresariaisAction,
        private readonly SyncPessoasJuridicasNegadasAction $syncPessoasNegadasAction,
    ) {}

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
        $user = $this->syncGruposEmpresariaisAction->execute($id, $request->validated()['grupo_ids']);

        return DataResponse::make($this->repository->makeEmpresarialPayload($user));
    }

    public function syncPessoasJuridicasNegadas(string $id, SyncPessoasJuridicasNegadasRequest $request): JsonResponse
    {
        $user = $this->syncPessoasNegadasAction->execute($id, $request->validated()['pessoa_uuids']);

        return DataResponse::make($this->repository->makeEmpresarialPayload($user));
    }

    public function empresarial(string $id): JsonResponse
    {
        $user = $this->repository->findByIdOrFail($id);

        return response()->json($this->repository->makeEmpresarialPayload($user));
    }

    public function empresarialGrupoEmpresas(string $id, string $grupoUuid): JsonResponse
    {
        $this->repository->findByIdOrFail($id);

        $empresas = $this->empresaRepository->listEmpresasForGrupoEmpresarial($grupoUuid)
            ->map(fn ($empresa) => [
                'uuid' => $empresa->uuid,
                'name' => $empresa->pessoa?->juridica?->nome_fantasia ?? $empresa->pessoa?->nome ?? $empresa->nome ?? null,
                'nome_fantasia' => $empresa->pessoa?->juridica?->nome_fantasia,
            ])
            ->filter(fn ($empresa) => ! empty($empresa['uuid']) && ! empty($empresa['name']))
            ->values();

        return response()->json(['data' => $empresas]);
    }

    public function empresarialGruposEmpresas(string $id, ListEmpresasPorGruposEmpresariaisRequest $request): JsonResponse
    {
        $this->repository->findByIdOrFail($id);

        return response()->json([
            'data' => $this->empresaRepository->listEmpresasForGruposEmpresariais(
                $request->validated('grupo_uuids')
            ),
        ]);
    }

    public function permissoes(string $id): JsonResponse
    {
        $user = $this->repository->findByIdOrFail($id);

        $permissoesGrupos = $user->gruposPermissao()
            ->with('permissoes:uuid,base,metodo')
            ->get()
            ->pluck('permissoes')
            ->flatten();

        $negadas = $user->permissoesNegadas()->get();
        $negadasIds = $negadas->pluck('uuid')->all();

        $permissoesRelacionadas = $permissoesGrupos
            ->merge($negadas)
            ->unique('uuid')
            ->filter(fn ($permissao) => ! empty($permissao->base) && ! empty($permissao->metodo))
            ->values()
            ->all();

        $areas = collect($permissoesRelacionadas)
            ->groupBy(fn ($permissao) => $this->areaKey((string) $permissao->base))
            ->map(fn (Collection $areaPermissoes, string $areaKey) => [
                'key' => $areaKey,
                'label' => $this->humanizeKey($areaKey),
                'children' => $areaPermissoes
                    ->groupBy(fn ($permissao) => (string) $permissao->base)
                    ->map(function (Collection $resourcePermissoes, string $resource) use ($negadasIds) {
                        $resourceKey = $this->resourceKey($resource);

                        return [
                            'key' => $resourceKey,
                            'label' => $this->humanizeKey($resourceKey),
                            'resource' => Str::of($resource)->lower()->value(),
                            'actions' => $resourcePermissoes
                                ->map(fn ($permissao) => [
                                    'method' => Str::of((string) $permissao->metodo)->lower()->value(),
                                    'uuid' => $permissao->uuid,
                                    'negada' => in_array($permissao->uuid, $negadasIds, true),
                                ])
                                ->sortBy(fn (array $action) => $this->methodSortOrder($action['method']))
                                ->values()
                                ->all(),
                        ];
                    })
                    ->sortBy('resource')
                    ->values()
                    ->all(),
            ])
            ->sortBy('key')
            ->values()
            ->all();

        $resourceCount = collect($areas)
            ->sum(fn (array $area) => count($area['children'] ?? []));

        return response()->json([
            'data' => [
                'areas' => $areas,
            ],
            'meta' => [
                'total_permissions' => count($permissoesRelacionadas),
                'total_denied_permissions' => count($negadasIds),
                'total_areas' => count($areas),
                'total_resources' => $resourceCount,
            ],
        ]);
    }

    private function areaKey(string $resource): string
    {
        $firstSegment = explode('/', Str::of($resource)->lower()->value())[0] ?? '';

        return Str::of($firstSegment)->replace('_', '-')->value();
    }

    private function resourceKey(string $resource): string
    {
        $resourcePath = Str::of($resource)->lower()->replace('_', '-')->value();
        $segments = explode('/', $resourcePath);

        if (count($segments) <= 1) {
            return $segments[0] ?? $resourcePath;
        }

        return implode('-', array_slice($segments, 1));
    }

    private function humanizeKey(string $value): string
    {
        return Str::of($value)
            ->replace(['/', '-', '_'], ' ')
            ->squish()
            ->title()
            ->value();
    }

    private function methodSortOrder(string $method): int
    {
        return match ($method) {
            'get' => 10,
            'post' => 20,
            'put' => 30,
            'patch' => 40,
            'delete' => 50,
            default => 100,
        };
    }
}
