<?php

namespace Database\Seeders\Autorizacao;

use App\Models\Autorizacao\Permissao;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class AdminPermissaoSeeder extends Seeder
{
    public function run(): void
    {
        $todasPermissoes = Permissao::pluck('uuid')->toArray();
        $adminGroup = $this->ensurePermissionGroup('ADMIN', 3, $this->empresaTipoUuid());
        $rootGroup = $this->ensurePermissionGroup('ROOT ADMIN', 4, null);

        $adminGroup->permissoes()->sync($todasPermissoes);
        $rootGroup->permissoes()->sync($todasPermissoes);

        $root = User::query()->withTrashed()->where('email', 'admin@example.com')->first();

        if ($root) {
            if (method_exists($root, 'restore')) {
                $root->restore();
            }

            $root->gruposPermissao()->sync([$rootGroup->uuid]);
            $root->permissoesNegadas()->detach();
        }

        $this->command->info("Grupo ADMIN criado com {$adminGroup->permissoes()->count()} permissões.");
        $this->command->info("Grupo ROOT ADMIN criado com {$rootGroup->permissoes()->count()} permissões.");

        if ($root) {
            $this->command->info("Usuário admin@example.com vinculado ao grupo ROOT ADMIN.");
        }
    }

    private function empresaTipoUuid(): string
    {
        $uuid = GrupoEmpresarialTipoPessoaPermitido::query()
            ->where('tipo', 'empresa')
            ->value('uuid');

        if (! is_string($uuid) || $uuid === '') {
            throw new RuntimeException('Tipo de pessoa permitido empresa não encontrado.');
        }

        return $uuid;
    }

    private function ensurePermissionGroup(string $nome, int $nivelAcesso, ?string $tipoPessoaPermitidoUuid): PermissaoGrupo
    {
        $grupo = PermissaoGrupo::withTrashed()
            ->whereRaw('upper(grupo_nome) = ?', [mb_strtoupper($nome)])
            ->first();

        $attributes = [
            'grupo_nome' => $nome,
            'nivel_acesso' => $nivelAcesso,
            'tipo_pessoa_permitido_uuid' => $tipoPessoaPermitidoUuid,
        ];

        if ($grupo) {
            if ($grupo->trashed()) {
                $grupo->restore();
            }

            $grupo->update($attributes);

            return $grupo;
        }

        return PermissaoGrupo::create(array_merge($attributes, [
            'uuid' => (string) Str::uuid(),
        ]));
    }
}
