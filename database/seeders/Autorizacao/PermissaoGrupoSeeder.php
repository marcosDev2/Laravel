<?php

namespace Database\Seeders\Autorizacao;

use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PermissaoGrupoSeeder extends Seeder
{
    private const GRUPOS = [
        'ROOT ADMIN' => ['nivel_acesso' => 4, 'tipo' => null],
        'ADMIN' => ['nivel_acesso' => 3, 'tipo' => 'empresa'],
        'DIRETORIA' => ['nivel_acesso' => 2, 'tipo' => 'empresa'],
        'FINANCEIRO' => ['nivel_acesso' => 2, 'tipo' => 'empresa'],
        'FISCAL' => ['nivel_acesso' => 2, 'tipo' => 'empresa'],
        'COMERCIAL' => ['nivel_acesso' => 2, 'tipo' => 'empresa'],
        'RH' => ['nivel_acesso' => 1, 'tipo' => 'empresa'],
        'OPERACIONAL' => ['nivel_acesso' => 1, 'tipo' => 'posto'],
    ];

    public function run(): void
    {
        foreach (self::GRUPOS as $grupoNome => $payload) {
            $tipoUuid = $this->tipoUuid($payload['tipo']);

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
                        'nivel_acesso' => $payload['nivel_acesso'],
                        'tipo_pessoa_permitido_uuid' => $tipoUuid,
                    ]);
                } else {
                    $grupo->update([
                        'nivel_acesso' => $payload['nivel_acesso'],
                        'tipo_pessoa_permitido_uuid' => $tipoUuid,
                    ]);
                }

                continue;
            }

            PermissaoGrupo::create([
                'uuid' => (string) Str::uuid(),
                'grupo_nome' => $grupoNome,
                'nivel_acesso' => $payload['nivel_acesso'],
                'tipo_pessoa_permitido_uuid' => $tipoUuid,
            ]);
        }

        $this->command?->info('Grupos de permissão semeados com sucesso.');
    }

    private function tipoUuid(?string $tipo): ?string
    {
        if ($tipo === null) {
            return null;
        }

        $uuid = GrupoEmpresarialTipoPessoaPermitido::query()
            ->where('tipo', $tipo)
            ->value('uuid');

        if (! is_string($uuid) || $uuid === '') {
            throw new \RuntimeException("Tipo de pessoa permitido {$tipo} não encontrado.");
        }

        return $uuid;
    }
}
