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
            ->whereRaw('upper(grupo_nome) = ?', ['ADMIN'])
            ->first();

        if ($grupo) {
            $grupo->restore();
            if ($grupo->grupo_nome !== 'ADMIN') {
                $grupo->update([
                    'grupo_nome' => 'ADMIN',
                    'nivel_acesso' => 5,
                ]);
            } else {
                $grupo->update(['nivel_acesso' => 5]);
            }
        } else {
            $grupo = PermissaoGrupo::create([
                'uuid' => (string) Str::uuid(),
                'grupo_nome' => 'ADMIN',
                'nivel_acesso' => 5,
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
