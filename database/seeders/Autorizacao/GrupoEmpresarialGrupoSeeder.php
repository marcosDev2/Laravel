<?php

namespace Database\Seeders\Autorizacao;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GrupoEmpresarialGrupoSeeder extends Seeder
{
    public function run(): void
    {
        $grupos = [
            ['nome' => 'MATRIZ', 'tipo' => 'empresa'],
            ['nome' => 'FILIAIS', 'tipo' => 'empresa'],
            ['nome' => 'FRANQUIAS', 'tipo' => 'empresa'],
            ['nome' => 'LOGISTICA', 'tipo' => 'transportadora'],
            ['nome' => 'POSTOS', 'tipo' => 'posto'],
            ['nome' => 'E-COMMERCE', 'tipo' => 'empresa'],
        ];

        foreach ($grupos as $payload) {
            $nome = $payload['nome'];
            $tipoUuid = GrupoEmpresarialTipoPessoaPermitido::query()
                ->where('tipo', $payload['tipo'])
                ->value('uuid');

            $grupo = GrupoEmpresarialGrupo::withTrashed()
                ->whereRaw('upper(nome) = ?', [mb_strtoupper($nome)])
                ->first();

            if ($grupo) {
                if ($grupo->trashed()) {
                    $grupo->restore();
                }

                $update = [];

                if ($grupo->nome !== $nome) {
                    $update['nome'] = $nome;
                }

                if ($tipoUuid !== null && $grupo->tipo_pessoa_permitido_uuid !== $tipoUuid) {
                    $update['tipo_pessoa_permitido_uuid'] = $tipoUuid;
                }

                if (!empty($update)) {
                    $grupo->update($update);
                }

                continue;
            }

            GrupoEmpresarialGrupo::create([
                'uuid' => (string) Str::uuid(),
                'nome' => $nome,
                'tipo_pessoa_permitido_uuid' => $tipoUuid,
            ]);
        }

        $this->command?->info('Grupos empresariais de autorização semeados com sucesso.');
    }
}
