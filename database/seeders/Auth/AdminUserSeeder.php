<?php

namespace Database\Seeders\Auth;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->withTrashed()->where('email', 'admin@example.com')->first();

        if ($user) {
            $user->fill([
                'cpf' => '11144477735',
                'email' => 'admin@example.com',
                'nome' => 'Administrador',
                'senha' => 'Admin@123',
                'status' => true,
                'pessoa_uuid' => null,
            ])->save();

            if (method_exists($user, 'restore')) {
                $user->restore();
            }

            return;
        }

        User::query()->create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'email' => 'admin@example.com',
            'nome' => 'Administrador',
            'senha' => 'Admin@123',
            'status' => true,
            'pessoa_uuid' => null,
        ]);
    }
}
