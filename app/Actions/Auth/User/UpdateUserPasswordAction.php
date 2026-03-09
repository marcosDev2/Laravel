<?php

namespace App\Actions\Auth\User;

use App\Models\User;
use App\Repositories\Auth\UserRepository;
use Illuminate\Support\Facades\DB;

class UpdateUserPasswordAction
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    public function execute(string $id, string $password): User
    {
        return DB::transaction(function () use ($id, $password): User {
            $user = $this->repository->findByIdOrFail($id);

            $user->update([
                'senha' => $password,
            ]);

            return $user->fresh();
        });
    }
}
