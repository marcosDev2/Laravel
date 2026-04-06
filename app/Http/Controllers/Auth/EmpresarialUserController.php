<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\User\CreateUserAction;
use App\Actions\Auth\User\DeleteUserAction;
use App\Actions\Auth\User\UpdateUserAction;
use App\Actions\Auth\User\UpdateUserPasswordAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\User\StoreUserRequest;
use App\Http\Requests\Auth\User\UpdateUserPasswordRequest;
use App\Http\Requests\Auth\User\UpdateUserRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Auth\UserRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Services\Auth\UserEmpresarialScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class EmpresarialUserController extends Controller
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EmpresaRepository $empresaRepository,
        private readonly UserEmpresarialScopeService $scopeService,
        private readonly CreateUserAction $createAction,
        private readonly UpdateUserAction $updateAction,
        private readonly UpdateUserPasswordAction $updatePasswordAction,
        private readonly DeleteUserAction $deleteAction,
    ) {}

    public function index(): JsonResponse
    {
        $perPage = (int) request()->query('per_page', 15);
        $filters = request()->only(['cpf', 'email', 'ativo', 'nome']);

        return PaginatedResponse::make(
            $this->userRepository->paginateForEmpresarialScope(request()->user(), $perPage, $filters)
        );
    }

    public function show(string $id): JsonResponse
    {
        return DataResponse::make(
            $this->userRepository->findShowPayloadByIdOrFailForEmpresarialScope(request()->user(), $id)
        );
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();

        $this->assertAllowedGrupoScope($data['usuario_empresarial_grupo'] ?? []);

        $user = $this->createAction->execute($data);

        return response()->json(
            $this->userRepository->makeMutationPayloadForEmpresarialScope(request()->user(), $user),
            Response::HTTP_CREATED
        );
    }

    public function update(string $id, UpdateUserRequest $request): JsonResponse
    {
        $this->userRepository->findByIdOrFailForEmpresarialScope(request()->user(), $id);

        $data = $request->validated();
        $this->assertAllowedGrupoScope($data['usuario_empresarial_grupo'] ?? []);

        $user = $this->updateAction->execute($id, $data);

        return response()->json(
            $this->userRepository->makeMutationPayloadForEmpresarialScope(request()->user(), $user)
        );
    }

    public function updatePassword(string $id, UpdateUserPasswordRequest $request): JsonResponse
    {
        $this->userRepository->findByIdOrFailForEmpresarialScope(request()->user(), $id);

        $user = $this->updatePasswordAction->execute($id, $request->validated()['password']);

        return response()->json(
            $this->userRepository->makeMutationPayloadForEmpresarialScope(request()->user(), $user)
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $this->userRepository->findByIdOrFailForEmpresarialScope(request()->user(), $id);

        $this->deleteAction->execute($id);

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function empresas(string $id): JsonResponse
    {
        $user = $this->userRepository->findByIdOrFailForEmpresarialScope(request()->user(), $id);

        $grupoUuids = $user->gruposEmpresariais()
            ->pluck('autorizacao.grupo_empresarial_grupo.uuid')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->values()
            ->all();

        $allowedGrupoUuids = array_values(array_intersect(
            $grupoUuids,
            $this->scopeService->allowedGrupoEmpresarialUuids(request()->user())
        ));

        return response()->json([
            'data' => $this->empresaRepository->listEmpresasForGruposEmpresariaisForUser($user, $allowedGrupoUuids),
        ]);
    }

    private function assertAllowedGrupoScope(array $grupoUuids): void
    {
        $invalidGrupoUuids = $this->scopeService->invalidGrupoEmpresarialUuidsForUser(
            request()->user(),
            $grupoUuids
        );

        if ($invalidGrupoUuids === []) {
            return;
        }

        throw ValidationException::withMessages([
            'usuario_empresarial_grupo' => 'Os grupos empresariais devem estar dentro do escopo do usuário autenticado.',
        ]);
    }
}
