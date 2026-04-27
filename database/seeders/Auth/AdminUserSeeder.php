<?php

namespace Database\Seeders\Auth;

use App\Models\User;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    private const ADMIN_CPF = '11144477735';

    private const ADMIN_EMAIL = 'admin@example.com';

    private const ADMIN_NOME = 'Rogerio Ramirudo';

    public function run(): void
    {
        $pessoa = $this->ensureAdminPessoa();
        $user = User::query()->withTrashed()->where('email', self::ADMIN_EMAIL)->first();

        if ($user) {
            $user->fill([
                'cpf' => self::ADMIN_CPF,
                'email' => self::ADMIN_EMAIL,
                'nome' => self::ADMIN_NOME,
                'senha' => 'Admin@123',
                'ativo' => true,
                'pessoa_uuid' => $pessoa->uuid,
            ])->save();

            if (method_exists($user, 'restore')) {
                $user->restore();
            }

            return;
        }

        User::query()->create([
            'uuid' => (string) Str::uuid(),
            'cpf' => self::ADMIN_CPF,
            'email' => self::ADMIN_EMAIL,
            'nome' => self::ADMIN_NOME,
            'senha' => 'Admin@123',
            'ativo' => true,
            'pessoa_uuid' => $pessoa->uuid,
        ]);
    }

    private function ensureAdminPessoa(): Pessoa
    {
        $pessoa = Pessoa::query()->withTrashed()->where('cpf_cnpj', self::ADMIN_CPF)->first();

        $attributes = [
            'uuid' => $pessoa?->uuid ?? (string) Str::uuid(),
            'pf_pj' => 'PF',
            'nome' => self::ADMIN_NOME,
            'cpf_cnpj' => self::ADMIN_CPF,
            'ativo' => true,
            'internacional' => false,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
        ];

        if ($pessoa) {
            $pessoa->fill($attributes)->save();

            if (method_exists($pessoa, 'restore')) {
                $pessoa->restore();
            }

            return $pessoa;
        }

        return Pessoa::query()->create($attributes);
    }
}
