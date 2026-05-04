<?php

namespace Database\Seeders\Auth;

use App\Models\Autorizacao\GrupoEmpresarial;
use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use App\Models\Autorizacao\Permissao;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class UsuariosAuthSeeder extends Seeder
{
    private const POSTO_TIPO = 'posto';
    private const POSTO_SCOPED_CNPJ = '99.999.999/0001-99';
    private const POSTO_SCOPED_NOME = 'POSTO SEED';
    private const POSTO_ADMIN_EMAIL = 'posto.admin@example.com';
    private const POSTO_ADMIN_CPF = '55566677788';
    private const POSTO_ADMIN_NOME = 'Posto Admin';
    private const POSTO_ADMIN_SENHA = 'Posto@123';
    private const POSTO_OPERADOR_EMAIL = 'posto.operador@example.com';
    private const POSTO_OPERADOR_CPF = '44455566677';
    private const POSTO_OPERADOR_NOME = 'Posto Operador';
    private const POSTO_OPERADOR_SENHA = 'Operador@123';

    private const APROMS_INTERNAL_USERS = [
        [
            'email' => 'leleco@aproms.com.br',
            'cpf' => '90123456789',
            'nome' => 'Leleco',
            'senha' => 'Leleco@123',
            'aproms_cnpj' => '04369329000185',
        ],
        [
            'email' => 'felipe.repita@aproms.com.br',
            'cpf' => '91234567890',
            'nome' => 'Felipe Repita',
            'senha' => 'Felipe@123',
            'aproms_cnpj' => '37168145000106',
        ],
    ];

    private const APROMS_PESSOAS = [
        '04369329000185' => [
            'uuid' => '093cbadf-2b28-44ea-a202-44b97e8ba4bb',
            'nome' => 'ASSOCIACAO DOS POSTOS DE COMBUSTIVEIS RODOVIARIOS DE MATO GROSSO DO SUL',
        ],
        '37168145000106' => [
            'uuid' => 'a50cabf7-ecd6-4afd-81bd-c232026195f7',
            'nome' => 'APROMS NET INSTITUICAO DE PAGAMENTO LTDA.',
        ],
    ];

    private const PERMISSION_BASES = [
        'CONFIGURACAO/USUARIOS',
        'CONFIGURACAO/GRUPOS-PERMISSAO',
        'CONFIGURACAO/GRUPOS-EMPRESARIAIS',
        'CONFIGURACAO/TIPOS-PESSOAS',
        'CRM/PESSOAS',
        'CRM/EMPRESAS',
        'CRM/POSTOS',
    ];

    private const POSTO_ROUTE_PERMISSIONS = [
        ['base' => 'POSTO/PROTOCOLOS', 'metodo' => 'GET'],
        ['base' => 'POSTO/PROTOCOLOS/RESUMO', 'metodo' => 'GET'],
        ['base' => 'POSTO/PROTOCOLOS/CRIAR-ITENS', 'metodo' => 'GET'],
        ['base' => 'POSTO/PROTOCOLOS/FINALIZAR', 'metodo' => 'POST'],
        ['base' => 'POSTO/PROTOCOLOS/SEM-IDENTIFICACAO', 'metodo' => 'POST'],
        ['base' => 'POSTO/PROTOCOLOS/CANCELAR', 'metodo' => 'PATCH'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedPermissionCatalog();

            $tipoPessoaPermitidoUuid = $this->postoTipoPessoaPermitidoUuid();
            $postoAdminGroup = $this->ensurePermissionGroup('POSTO ADMIN', 2, $tipoPessoaPermitidoUuid);
            $postoOperadorGroup = $this->ensurePermissionGroup('POSTO OPERADOR', 1, $tipoPessoaPermitidoUuid);
            $postosGrupoEmpresarialUuid = $this->ensurePostoScopeGroup();

            $postoAdmin = $this->ensureUser(
                self::POSTO_ADMIN_EMAIL,
                self::POSTO_ADMIN_CPF,
                self::POSTO_ADMIN_NOME,
                self::POSTO_ADMIN_SENHA
            );

            $postoOperador = $this->ensureUser(
                self::POSTO_OPERADOR_EMAIL,
                self::POSTO_OPERADOR_CPF,
                self::POSTO_OPERADOR_NOME,
                self::POSTO_OPERADOR_SENHA
            );

            $postoAdmin->gruposPermissao()->sync([$postoAdminGroup->uuid]);
            $postoOperador->gruposPermissao()->sync([$postoOperadorGroup->uuid]);

            $this->syncPermissions($postoAdminGroup, $this->postoAdminPermissionUuids());
            $this->syncPermissions($postoOperadorGroup, $this->postoOperadorPermissionUuids());

            $this->ensureEmpresarialScope($postoAdmin, $postosGrupoEmpresarialUuid);
            $this->ensureEmpresarialScope($postoOperador, $postosGrupoEmpresarialUuid);
            $this->ensureApromsInternalUsers();

            $this->command?->info('Usuarios operacionais de auth semeados com sucesso.');
        });
    }

    private function seedPermissionCatalog(): void
    {
        foreach (self::PERMISSION_BASES as $base) {
            foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $metodo) {
                $this->ensureRoutePermission($base, $metodo);
            }
        }

        foreach (self::POSTO_ROUTE_PERMISSIONS as $permission) {
            $this->ensureRoutePermission($permission['base'], $permission['metodo']);
        }
    }

    private function ensureRoutePermission(string $base, string $metodo): void
    {
        $existing = DB::table('autorizacao.permissao')
            ->where('base', $base)
            ->where('metodo', $metodo)
            ->first();

        if ($existing) {
            DB::table('autorizacao.permissao')
                ->where('uuid', $existing->uuid)
                ->update([
                    'updated_at' => now(),
                ]);

            return;
        }

        DB::table('autorizacao.permissao')->insert([
            'uuid' => (string) Str::uuid(),
            'base' => $base,
            'metodo' => $metodo,
            'campo' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function ensurePermissionGroup(string $nome, int $nivelAcesso, string $tipoPessoaPermitidoUuid): PermissaoGrupo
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

    private function ensurePostoScopeGroup(): string
    {
        $grupoEmpresarialGrupo = GrupoEmpresarialGrupo::query()
            ->whereRaw('upper(nome) = ?', ['POSTOS'])
            ->first();

        if (! $grupoEmpresarialGrupo instanceof GrupoEmpresarialGrupo) {
            throw new RuntimeException('Grupo empresarial POSTOS não encontrado para semear o escopo operacional.');
        }

        $pessoa = Pessoa::query()->withTrashed()->where('cpf_cnpj', self::POSTO_SCOPED_CNPJ)->first();

        $attributes = [
            'uuid' => $pessoa?->uuid ?? (string) Str::uuid(),
            'pf_pj' => 'PJ',
            'nome' => self::POSTO_SCOPED_NOME,
            'cpf_cnpj' => self::POSTO_SCOPED_CNPJ,
            'ativo' => true,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => true,
            'prospect' => false,
            'socio' => false,
            'empresa' => true,
        ];

        if ($pessoa) {
            $pessoa->fill($attributes)->save();

            if (method_exists($pessoa, 'restore')) {
                $pessoa->restore();
            }
        } else {
            $pessoa = Pessoa::query()->create($attributes);
        }

        $existing = GrupoEmpresarial::query()
            ->where('grupo_empresarial_uuid', $grupoEmpresarialGrupo->uuid)
            ->where('pessoa_uuid', $pessoa->uuid)
            ->first();

        if (! $existing) {
            GrupoEmpresarial::query()->create([
                'uuid' => (string) Str::uuid(),
                'grupo_empresarial_uuid' => $grupoEmpresarialGrupo->uuid,
                'pessoa_uuid' => $pessoa->uuid,
            ]);
        }

        return $grupoEmpresarialGrupo->uuid;
    }

    private function ensureUser(string $email, string $cpf, string $nome, string $senha): User
    {
        $pessoa = Pessoa::query()->withTrashed()->where('cpf_cnpj', $cpf)->first();

        $pessoaAttributes = [
            'uuid' => $pessoa?->uuid ?? (string) Str::uuid(),
            'pf_pj' => 'PF',
            'nome' => $nome,
            'cpf_cnpj' => $cpf,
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
            'empresa' => false,
        ];

        if ($pessoa) {
            $pessoa->fill($pessoaAttributes)->save();

            if (method_exists($pessoa, 'restore')) {
                $pessoa->restore();
            }
        } else {
            $pessoa = Pessoa::query()->create($pessoaAttributes);
        }

        $user = User::query()->withTrashed()->where('email', $email)->first();

        $userAttributes = [
            'cpf' => $cpf,
            'email' => $email,
            'nome' => $nome,
            'senha' => $senha,
            'ativo' => true,
            'pessoa_uuid' => $pessoa->uuid,
        ];

        if ($user) {
            $user->fill($userAttributes)->save();

            if (method_exists($user, 'restore')) {
                $user->restore();
            }

            return $user;
        }

        return User::query()->create(array_merge($userAttributes, [
            'uuid' => (string) Str::uuid(),
        ]));
    }

    private function ensureApromsInternalUsers(): void
    {
        foreach (self::APROMS_INTERNAL_USERS as $internalUser) {
            $apromsPessoa = $this->ensureApromsPessoa($internalUser['aproms_cnpj']);

            $user = User::query()->withTrashed()->where('email', $internalUser['email'])->first();

            $userAttributes = [
                'cpf' => $internalUser['cpf'],
                'email' => $internalUser['email'],
                'nome' => $internalUser['nome'],
                'senha' => $internalUser['senha'],
                'ativo' => true,
                'pessoa_uuid' => $apromsPessoa->uuid,
            ];

            if ($user) {
                $user->fill($userAttributes)->save();

                if (method_exists($user, 'restore')) {
                    $user->restore();
                }

                continue;
            }

            User::query()->create(array_merge($userAttributes, [
                'uuid' => (string) Str::uuid(),
            ]));
        }
    }

    private function ensureApromsPessoa(string $cnpj): Pessoa
    {
        $apromsPessoa = self::APROMS_PESSOAS[$cnpj] ?? null;

        if (! is_array($apromsPessoa)) {
            throw new RuntimeException("Pessoa APROMS {$cnpj} não configurada para semear usuário interno.");
        }

        $pessoa = Pessoa::query()
            ->withTrashed()
            ->whereRaw("regexp_replace(cpf_cnpj, '\\D', '', 'g') = ?", [$cnpj])
            ->first();

        if ($pessoa && $pessoa->uuid !== $apromsPessoa['uuid']) {
            $pessoa->forceFill([
                'cpf_cnpj' => $this->legacyCpfCnpj($cnpj, $pessoa->uuid),
                'updated_at' => now(),
            ])->save();

            $pessoa = Pessoa::query()->withTrashed()->where('uuid', $apromsPessoa['uuid'])->first();
        }

        $pessoa ??= Pessoa::query()->withTrashed()->where('uuid', $apromsPessoa['uuid'])->first();

        $attributes = [
            'uuid' => $apromsPessoa['uuid'],
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => $cnpj,
            'pf_pj' => 'PJ',
            'nome' => $apromsPessoa['nome'],
            'cliente' => true,
            'fornecedor' => true,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'empresa' => true,
            'ativo' => true,
        ];

        if ($pessoa) {
            $pessoa->fill($attributes)->save();

            if (method_exists($pessoa, 'restore')) {
                $pessoa->restore();
            }
        } else {
            $pessoa = Pessoa::query()->create($attributes);
        }

        $empresa = Empresa::query()->withTrashed()->where('pessoa_uuid', $pessoa->uuid)->first();

        if ($empresa) {
            $empresa->fill(['ativo' => true])->save();

            if (method_exists($empresa, 'restore')) {
                $empresa->restore();
            }
        } else {
            Empresa::query()->create([
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $pessoa->uuid,
                'ativo' => true,
            ]);
        }

        return $pessoa;
    }

    private function legacyCpfCnpj(string $cpfCnpj, string $uuid): string
    {
        return substr($cpfCnpj . '-' . str_replace('-', '', $uuid), 0, 20);
    }

    private function postoTipoPessoaPermitidoUuid(): string
    {
        $uuid = GrupoEmpresarialTipoPessoaPermitido::query()
            ->where('tipo', self::POSTO_TIPO)
            ->value('uuid');

        if (! is_string($uuid) || $uuid === '') {
            throw new RuntimeException('Tipo de pessoa permitido posto não encontrado.');
        }

        return $uuid;
    }

    private function syncPermissions(PermissaoGrupo $grupo, array $permissionUuids): void
    {
        $grupo->permissoes()->sync($permissionUuids);
    }

    /**
     * @return array<int, string>
     */
    private function postoAdminPermissionUuids(): array
    {
        return Permissao::query()
            ->whereRaw("base not like 'CONFIGURACAO/%'")
            ->pluck('uuid')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function postoOperadorPermissionUuids(): array
    {
        return Permissao::query()
            ->whereRaw("base not like 'CONFIGURACAO/%'")
            ->where('metodo', 'GET')
            ->pluck('uuid')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->values()
            ->all();
    }

    private function ensureEmpresarialScope(User $user, string $grupoEmpresarialUuid): void
    {
        $exists = DB::table('autorizacao.usuario_empresarial_grupo')
            ->where('usuario_uuid', $user->uuid)
            ->where('grupo_empresarial_uuid', $grupoEmpresarialUuid)
            ->exists();

        if ($exists) {
            return;
        }

        DB::table('autorizacao.usuario_empresarial_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_empresarial_uuid' => $grupoEmpresarialUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

}
