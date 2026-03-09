<?php

namespace App\Repositories\Auth;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class UserRepository
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $cpf = $filters['cpf'] ?? null;
        $email = $filters['email'] ?? null;
        $ativo = $filters['ativo'] ?? null;
        $nome = $filters['nome'] ?? null;

        return User::query()
            ->with([
                'gruposEmpresariais:uuid,nome',
                'gruposPermissao:uuid,grupo_nome',
            ])
            ->when($cpf, fn($query) => $query->where('cpf', preg_replace('/\D/', '', $cpf)))
            ->when($email, fn($query) => $query->whereRaw('lower(email) = lower(?)', [$email]))
            ->when(!is_null($ativo), fn($query) => $query->where('ativo', (bool) $ativo))
            ->when($nome, fn($query) => $query->where('nome', 'ilike', "%{$nome}%"))
            ->orderBy('nome')
            ->paginate($perPage)
            ->through(fn(User $user) => [
                'uuid' => $user->uuid,
                'pessoa_uuid' => $user->pessoa_uuid,
                'usuario_empresarial_grupo' => $user->gruposEmpresariais
                    ->pluck('nome')
                    ->values(),
                'usuario_permissao_grupo' => $user->gruposPermissao
                    ->pluck('grupo_nome')
                    ->values(),
                'email' => $user->email,
                'nome' => $user->nome,
                'cpf' => $user->cpf,
                'ativo' => (bool) $user->ativo,
                'created_at' => $this->formatDate($user->created_at),
                'deleted_at' => $this->formatDate($user->deleted_at),
            ]);
    }

    public function findByIdOrFail(string $id): User
    {
        return User::where('uuid', $id)->firstOrFail();
    }

    public function findShowPayloadByIdOrFail(string $id): array
    {
        $user = User::query()
            ->with([
                'gruposEmpresariais:uuid,nome',
                'gruposPermissao:uuid,grupo_nome',
            ])
            ->where('uuid', $id)
            ->firstOrFail();

        return [
            'uuid' => $user->uuid,
            'pessoa_uuid' => $user->pessoa_uuid,
            'usuario_empresarial_grupo' => $user->gruposEmpresariais
                ->pluck('nome')
                ->values(),
            'usuario_permissao_grupo' => $user->gruposPermissao
                ->pluck('grupo_nome')
                ->values(),
            'email' => $user->email,
            'nome' => $user->nome,
            'cpf' => $user->cpf,
            'ativo' => (bool) $user->ativo,
            'created_at' => $this->formatDate($user->created_at),
            'deleted_at' => $this->formatDate($user->deleted_at),
        ];
    }

    public function makeMutationPayload(User $user): array
    {
        $user->loadMissing([
            'gruposEmpresariais:uuid,nome',
            'gruposPermissao:uuid,grupo_nome',
        ]);

        return [
            'uuid' => $user->uuid,
            'pessoa_uuid' => $user->pessoa_uuid,
            'usuario_empresarial_grupo' => $user->gruposEmpresariais
                ->pluck('nome')
                ->values(),
            'usuario_permissao_grupo' => $user->gruposPermissao
                ->pluck('grupo_nome')
                ->values(),
            'email' => $user->email,
            'nome' => $user->nome,
            'cpf' => $user->cpf,
            'ativo' => (bool) $user->ativo,
            'created_at' => $this->formatDate($user->created_at),
            'deleted_at' => $this->formatDate($user->deleted_at),
        ];
    }

    private function formatDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->format('d/m/Y');
        }

        try {
            return Carbon::parse((string) $value)->format('d/m/Y');
        } catch (\Throwable) {
            return null;
        }
    }
}
