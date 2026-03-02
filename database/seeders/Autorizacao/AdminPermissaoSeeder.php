<?php

namespace Database\Seeders\Autorizacao;

use App\Models\Autorizacao\Permissao;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminPermissaoSeeder extends Seeder
{
    public function run(): void
    {
        $grupo = PermissaoGrupo::withTrashed()
            ->where('grupo_nome', 'ADMIN')
            ->first();

        if ($grupo) {
            $grupo->restore();
        } else {
            $grupo = PermissaoGrupo::create([
                'grupo_nome' => 'Admin',
            ]);
        }

        $todasPermissoes = Permissao::pluck('uuid')->toArray();
        $grupo->permissoes()->sync($todasPermissoes);

        $admin = User::where('email', 'admin@example.com')->first();

        if ($admin) {
            $admin->gruposPermissao()->syncWithoutDetaching([
                $grupo->uuid => ['uuid' => (string) Str::uuid()],
            ]);

            $admin->permissoesNegadas()->detach();
        }

        $this->command->info("Grupo ADMIN criado com {$grupo->permissoes()->count()} permissões.");

        if ($admin) {
            $this->command->info("Usuário admin@example.com vinculado ao grupo ADMIN.");
        }
    }
}
