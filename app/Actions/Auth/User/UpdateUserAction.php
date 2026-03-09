<?php

namespace App\Actions\Auth\User;

use App\Models\User;
use App\Repositories\Auth\UserRepository;
use Illuminate\Support\Facades\DB;

class UpdateUserAction
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    public function execute(string $id, array $data): User
    {
        return DB::transaction(function () use ($id, $data): User {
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

            if (array_key_exists('ativo', $data)) {
                $fields['ativo'] = $data['ativo'];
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

            $this->syncRelacionamentos($user, $data);

            return $user->fresh();
        });
    }

    private function syncRelacionamentos(User $user, array $data): void
    {
        if (array_key_exists('usuario_empresarial_grupo', $data)) {
            $user->gruposEmpresariais()->sync($data['usuario_empresarial_grupo']);
        }

        if (array_key_exists('usuario_permissao_grupo', $data)) {
            $user->gruposPermissao()->sync($data['usuario_permissao_grupo']);
        }
    }
}
