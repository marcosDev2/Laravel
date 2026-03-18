<?php

namespace Database\Seeders\Autorizacao;

use App\Models\Autorizacao\PermissaoGrupo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PermissaoGrupoSeeder extends Seeder
{
    public function run(): void
    {
        $grupos = [
            'ADMIN',
            'DIRETORIA',
            'FINANCEIRO',
            'FISCAL',
            'COMERCIAL',
            'OPERACIONAL',
            'RH',
        ];

        foreach ($grupos as $grupoNome) {
            $grupo = PermissaoGrupo::withTrashed()
                ->whereRaw('upper(grupo_nome) = ?', [mb_strtoupper($grupoNome)])
                ->first();

            if ($grupo) {
                if ($grupo->trashed()) {
                    $grupo->restore();
                }

                if ($grupo->grupo_nome !== $grupoNome) {
                    $grupo->update(['grupo_nome' => $grupoNome]);
                }

                continue;
            }

            PermissaoGrupo::create([
                'uuid' => (string) Str::uuid(),
                'grupo_nome' => $grupoNome,
            ]);
        }

        $this->command?->info('Grupos de permissão semeados com sucesso.');
    }
}
