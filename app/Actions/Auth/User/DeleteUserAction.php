<?php

namespace App\Actions\Auth\User;

use App\Repositories\Auth\UserRepository;

class DeleteUserAction
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    public function execute(string $id): void
    {
        $user = $this->repository->findByIdOrFail($id);

        $user->tokens()->delete();

        $user->delete();
    }
}
