<?php

namespace Database\Seeders\Autorizacao;

use App\Models\Autorizacao\PermissaoGrupo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PermissaoGrupoSeeder extends Seeder
{
    private const GRUPOS = [
        'ADMIN' => 5,
        'DIRETORIA' => 4,
        'FINANCEIRO' => 3,
        'FISCAL' => 3,
        'COMERCIAL' => 2,
        'RH' => 1,
        'OPERACIONAL' => 1,
    ];

    public function run(): void
    {
        foreach (self::GRUPOS as $grupoNome => $nivelAcesso) {
            $grupo = PermissaoGrupo::withTrashed()
                ->whereRaw('upper(grupo_nome) = ?', [mb_strtoupper($grupoNome)])
                ->first();

            if ($grupo) {
                if ($grupo->trashed()) {
                    $grupo->restore();
                }

                if ($grupo->grupo_nome !== $grupoNome) {
                    $grupo->update([
                        'grupo_nome' => $grupoNome,
                        'nivel_acesso' => $nivelAcesso,
                    ]);
                } else {
                    $grupo->update(['nivel_acesso' => $nivelAcesso]);
                }

                continue;
            }

            PermissaoGrupo::create([
                'uuid' => (string) Str::uuid(),
                'grupo_nome' => $grupoNome,
                'nivel_acesso' => $nivelAcesso,
            ]);
        }

        $this->command?->info('Grupos de permissão semeados com sucesso.');
    }
}
