<?php

namespace App\Actions\Auth\User;

use App\Models\User;

class CreateUserAction
{
    public function execute(array $data): User
    {
        return User::create([
            'cpf' => preg_replace('/\D/', '', $data['cpf'] ?? ''),
            'senha' => $data['password'],
            'email' => strtolower($data['email']),
            'nome' => $data['nome'],
            'status' => $data['status'] ?? true,
            'pessoa_uuid' => $data['pessoa_uuid'] ?? null,
        ]);
    }
}
