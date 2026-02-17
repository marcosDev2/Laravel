<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\User\CreateUserAction;
use App\Actions\Auth\User\DeleteUserAction;
use App\Actions\Auth\User\UpdateUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\User\StoreUserRequest;
use App\Http\Requests\Auth\User\UpdateUserRequest;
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
        private readonly DeleteUserAction $deleteAction,
    ) {
    }

    public function index(): JsonResponse
    {
        $perPage = (int) request()->query('per_page', 15);
        $filters = request()->only(['cpf', 'email', 'status', 'nome']);

        return PaginatedResponse::make($this->repository->paginate($perPage, $filters));
    }

    public function show(string $id): JsonResponse
    {
        return DataResponse::make($this->repository->findByIdOrFail($id));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->createAction->execute($request->validated());

        return response()->json($user, Response::HTTP_CREATED);
    }

    public function update(string $id, UpdateUserRequest $request): JsonResponse
    {
        $user = $this->updateAction->execute($id, $request->validated());

        return response()->json($user);
    }

    public function destroy(string $id): JsonResponse
    {
        $this->deleteAction->execute($id);

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
