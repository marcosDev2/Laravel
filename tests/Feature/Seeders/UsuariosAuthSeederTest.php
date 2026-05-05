<?php

namespace Tests\Feature\Seeders;

use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use App\Models\Autorizacao\Permissao;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use App\Services\Auth\UserEmpresarialScopeService;
use Database\Seeders\Auth\AdminUserSeeder;
use Database\Seeders\Auth\UsuariosAuthSeeder;
use Database\Seeders\Autorizacao\AdminPermissaoSeeder;
use Database\Seeders\Autorizacao\GrupoEmpresarialGrupoSeeder;
use Database\Seeders\Autorizacao\GrupoEmpresarialTipoPessoaPermitidoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuariosAuthSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuarios_auth_seeder_creates_posto_hierarchy_and_keeps_root_full_access(): void
    {
        $this->seedRequiredData();

        $this->seed(UsuariosAuthSeeder::class);
        $this->seed(AdminPermissaoSeeder::class);
        $this->seed(UsuariosAuthSeeder::class);

        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
        $postoAdmin = User::query()->where('email', 'posto.admin@example.com')->firstOrFail();
        $postoOperador = User::query()->where('email', 'posto.operador@example.com')->firstOrFail();
        $leleco = User::query()->where('email', 'leleco@aproms.com.br')->firstOrFail();
        $felipeRepita = User::query()->where('email', 'felipe.repita@aproms.com.br')->firstOrFail();

        $adminGroup = PermissaoGrupo::query()
            ->whereRaw('upper(grupo_nome) = ?', ['ADMIN'])
            ->firstOrFail();

        $rootGroup = PermissaoGrupo::query()
            ->whereRaw('upper(grupo_nome) = ?', ['ROOT ADMIN'])
            ->firstOrFail();

        $postoAdminGroup = PermissaoGrupo::query()
            ->whereRaw('upper(grupo_nome) = ?', ['POSTO ADMIN'])
            ->firstOrFail();

        $postoOperadorGroup = PermissaoGrupo::query()
            ->whereRaw('upper(grupo_nome) = ?', ['POSTO OPERADOR'])
            ->firstOrFail();

        $postoTipoUuid = GrupoEmpresarialTipoPessoaPermitido::query()
            ->where('tipo', 'posto')
            ->value('uuid');

        $this->assertSame($postoTipoUuid, $postoAdminGroup->tipo_pessoa_permitido_uuid);
        $this->assertSame($postoTipoUuid, $postoOperadorGroup->tipo_pessoa_permitido_uuid);
        $this->assertSame(3, (int) $adminGroup->nivel_acesso);
        $this->assertSame(4, (int) $rootGroup->nivel_acesso);
        $this->assertSame(2, (int) $postoAdminGroup->nivel_acesso);
        $this->assertSame(1, (int) $postoOperadorGroup->nivel_acesso);

        $this->assertDatabaseHas('autorizacao.usuario_permissao_grupo', [
            'usuario_uuid' => $admin->uuid,
            'grupo_uuid' => $rootGroup->uuid,
        ]);

        $this->assertSame(
            Permissao::query()->count(),
            $adminGroup->permissoes()->count()
        );

        $this->assertSame(
            Permissao::query()->count(),
            $rootGroup->permissoes()->count()
        );

        $postoAdminExpected = Permissao::query()
            ->whereRaw("base not like 'CONFIGURACAO/%'")
            ->count();

        $postoOperadorExpected = Permissao::query()
            ->whereRaw("base not like 'CONFIGURACAO/%'")
            ->where('metodo', 'GET')
            ->count();

        $this->assertSame($postoAdminExpected, $postoAdminGroup->permissoes()->count());
        $this->assertSame($postoOperadorExpected, $postoOperadorGroup->permissoes()->count());
        $this->assertGreaterThan($postoOperadorGroup->permissoes()->count(), $postoAdminGroup->permissoes()->count());

        $configPermission = Permissao::query()
            ->where('base', 'CONFIGURACAO/USUARIOS')
            ->where('metodo', 'GET')
            ->firstOrFail();

        $this->assertDatabaseMissing('autorizacao.permissao_grupo_permissao', [
            'grupo_uuid' => $postoAdminGroup->uuid,
            'permissao_uuid' => $configPermission->uuid,
        ]);

        $postoProtocoloFinalizar = Permissao::query()
            ->where('base', 'POSTO/PROTOCOLOS/FINALIZAR')
            ->where('metodo', 'POST')
            ->firstOrFail();

        $postoProtocoloListar = Permissao::query()
            ->where('base', 'POSTO/PROTOCOLOS')
            ->where('metodo', 'GET')
            ->firstOrFail();

        $postoProtocoloCancelar = Permissao::query()
            ->where('base', 'POSTO/PROTOCOLOS/CANCELAR')
            ->where('metodo', 'PATCH')
            ->firstOrFail();

        $this->assertDatabaseHas('autorizacao.permissao_grupo_permissao', [
            'grupo_uuid' => $postoAdminGroup->uuid,
            'permissao_uuid' => $postoProtocoloFinalizar->uuid,
        ]);

        $this->assertDatabaseHas('autorizacao.permissao_grupo_permissao', [
            'grupo_uuid' => $postoAdminGroup->uuid,
            'permissao_uuid' => $postoProtocoloCancelar->uuid,
        ]);

        $this->assertDatabaseHas('autorizacao.permissao_grupo_permissao', [
            'grupo_uuid' => $postoOperadorGroup->uuid,
            'permissao_uuid' => $postoProtocoloListar->uuid,
        ]);

        $this->assertDatabaseMissing('autorizacao.permissao_grupo_permissao', [
            'grupo_uuid' => $postoOperadorGroup->uuid,
            'permissao_uuid' => $postoProtocoloFinalizar->uuid,
        ]);

        $this->assertDatabaseMissing('autorizacao.permissao_grupo_permissao', [
            'grupo_uuid' => $postoOperadorGroup->uuid,
            'permissao_uuid' => $postoProtocoloCancelar->uuid,
        ]);

        $scopeService = app(UserEmpresarialScopeService::class);

        $this->assertCount(1, $scopeService->allowedGrupoEmpresarialUuids($postoAdmin));
        $this->assertCount(1, $scopeService->allowedGrupoEmpresarialUuids($postoOperador));

        $this->assertDatabaseHas('autorizacao.usuario_permissao_grupo', [
            'usuario_uuid' => $postoAdmin->uuid,
            'grupo_uuid' => $postoAdminGroup->uuid,
        ]);

        $this->assertDatabaseHas('autorizacao.usuario_permissao_grupo', [
            'usuario_uuid' => $postoOperador->uuid,
            'grupo_uuid' => $postoOperadorGroup->uuid,
        ]);

        $this->assertDatabaseHas('autorizacao.usuario_empresarial_grupo', [
            'usuario_uuid' => $postoAdmin->uuid,
        ]);

        $this->assertDatabaseHas('autorizacao.usuario_empresarial_grupo', [
            'usuario_uuid' => $postoOperador->uuid,
        ]);

        $this->assertDatabaseHas('crm.pessoa', [
            'cpf_cnpj' => '04369329000185',
            'empresa' => true,
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('crm.pessoa', [
            'cpf_cnpj' => '37168145000106',
            'empresa' => true,
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('crm.empresa', [
            'pessoa_uuid' => $leleco->pessoa_uuid,
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('crm.empresa', [
            'pessoa_uuid' => $felipeRepita->pessoa_uuid,
            'ativo' => true,
        ]);
    }

    private function seedRequiredData(): void
    {
        $this->seed([
            AdminUserSeeder::class,
            GrupoEmpresarialTipoPessoaPermitidoSeeder::class,
            GrupoEmpresarialGrupoSeeder::class,
        ]);
    }
}
