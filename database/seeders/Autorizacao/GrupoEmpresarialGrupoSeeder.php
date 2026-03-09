<?php

namespace Database\Seeders\Autorizacao;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use Illuminate\Database\Seeder;

class GrupoEmpresarialGrupoSeeder extends Seeder
{
    public function run(): void
    {
        $grupos = [
            'MATRIZ',
            'FILIAIS',
            'FRANQUIAS',
            'LOGISTICA',
            'E-COMMERCE',
        ];

        foreach ($grupos as $nome) {
            $grupo = GrupoEmpresarialGrupo::withTrashed()
                ->whereRaw('upper(nome) = ?', [mb_strtoupper($nome)])
                ->first();

            if ($grupo) {
                if ($grupo->trashed()) {
                    $grupo->restore();
                }

                if ($grupo->nome !== $nome) {
                    $grupo->update(['nome' => $nome]);
                }

                continue;
            }

            GrupoEmpresarialGrupo::create([
                'nome' => $nome,
            ]);
        }

        $this->command?->info('Grupos empresariais de autorização semeados com sucesso.');
    }
}
