<?php

namespace App\Actions\Auth\User;

use App\Models\User;
use App\Repositories\Auth\UserRepository;

class UpdateUserAction
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    public function execute(string $id, array $data): User
    {
        $user = $this->repository->findByIdOrFail($id);

        $fields = [];

        if (array_key_exists('nome', $data)) {
            $fields['nome'] = $data['nome'];
        }

        if (array_key_exists('email', $data)) {
            $fields['email'] = strtolower($data['email']);
        }

        if (array_key_exists('cpf', $data)) {
            $fields['cpf'] = preg_replace('/\D/', '', $data['cpf']);
        }

        if (array_key_exists('status', $data)) {
            $fields['status'] = $data['status'];
        }

        if (array_key_exists('pessoa_uuid', $data)) {
            $fields['pessoa_uuid'] = $data['pessoa_uuid'];
        }

        if (array_key_exists('password', $data) && !empty($data['password'])) {
            $fields['senha'] = $data['password'];
        }

        if (!empty($fields)) {
            $user->update($fields);
        }

        return $user->fresh();
    }
}
