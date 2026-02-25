<?php

namespace App\Repositories\Auth;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $cpf = $filters['cpf'] ?? null;
        $email = $filters['email'] ?? null;
        $status = $filters['status'] ?? null;
        $nome = $filters['nome'] ?? null;

        return User::query()
            ->when($cpf, fn($query) => $query->where('cpf', preg_replace('/\D/', '', $cpf)))
            ->when($email, fn($query) => $query->whereRaw('lower(email) = lower(?)', [$email]))
            ->when(!is_null($status), fn($query) => $query->where('status', (bool) $status))
            ->when($nome, fn($query) => $query->where('nome', 'ilike', "%{$nome}%"))
            ->orderBy('nome')
            ->paginate($perPage);
    }

    public function findByIdOrFail(string $id): User
    {
        return User::where('uuid', $id)->firstOrFail();
    }
}
