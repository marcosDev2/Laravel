<?php

namespace App\Repositories\Auth;

use App\Models\Auth\PersonalAccessToken;
use App\Models\User;

class AuthRepository
{
    public function createUser(array $data): User
    {
        return User::create([
            'cpf' => preg_replace('/\D/', '', $data['cpf'] ?? ''),
            'senha' => $data['password'] ?? '',
            'email' => strtolower($data['email'] ?? ''),
            'nome' => $data['nome'] ?? null,
            'status' => $data['status'] ?? true,
            'pessoa_uuid' => $data['pessoa_uuid'] ?? null,
        ]);
    }

    public function findRefreshToken(string $refreshToken): ?PersonalAccessToken
    {
        return PersonalAccessToken::findToken($refreshToken);
    }

    public function getUserData(User $user): array
    {
        return [
            'uuid' => $user->uuid,
            'cpf' => $user->cpf,
            'email' => $user->email,
            'nome' => $user->nome,
            'status' => $user->status,
            'pessoa_uuid' => $user->pessoa_uuid,
        ];
    }
}
