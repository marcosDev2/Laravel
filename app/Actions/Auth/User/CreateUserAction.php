<?php

namespace App\Actions\Auth\User;

use App\Models\User;
use App\Services\Auth\UserEmpresarialScopeService;
use Illuminate\Support\Facades\DB;

class CreateUserAction
{
    public function __construct(
        private readonly UserEmpresarialScopeService $userEmpresarialScopeService,
    ) {}

    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'cpf' => preg_replace('/\D/', '', $data['cpf'] ?? ''),
                'senha' => $data['password'],
                'email' => strtolower($data['email']),
                'nome' => $data['nome'],
                'ativo' => $data['ativo'] ?? true,
                'pessoa_uuid' => $data['pessoa_uuid'] ?? null,
            ]);

            $this->syncRelacionamentos($user, $data);

            return $user->fresh();
        });
    }

    private function syncRelacionamentos(User $user, array $data): void
    {
        if (array_key_exists('usuario_empresarial_grupo', $data)) {
            $user->gruposEmpresariais()->sync($data['usuario_empresarial_grupo']);
            $this->userEmpresarialScopeService->pruneNegadasOutsideScope($user);
        }

        if (array_key_exists('usuario_permissao_grupo', $data)) {
            $user->gruposPermissao()->sync($data['usuario_permissao_grupo']);
        }

        if (array_key_exists('usuario_permissao_negada', $data)) {
            $user->permissoesNegadas()->sync($data['usuario_permissao_negada']);
        }
    }
}
