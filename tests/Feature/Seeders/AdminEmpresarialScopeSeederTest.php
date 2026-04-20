<?php

namespace Tests\Feature\Seeders;

use App\Models\User;
use App\Services\Auth\UserAuthContextService;
use Database\Seeders\Auth\AdminUserSeeder;
use Database\Seeders\Autorizacao\AdminEmpresarialScopeSeeder;
use Database\Seeders\Autorizacao\GrupoEmpresarialGrupoSeeder;
use Database\Seeders\Autorizacao\GrupoEmpresarialTipoPessoaPermitidoSeeder;
use Database\Seeders\Crm\BandeiraSeeder;
use Database\Seeders\Crm\CidadeSeeder;
use Database\Seeders\Crm\ClassificacaoSeeder;
use Database\Seeders\Crm\EmpresaSeeder;
use Database\Seeders\Crm\EstadoSeeder;
use Database\Seeders\Crm\GrupoEmpresarialSeeder;
use Database\Seeders\Crm\PessoaSeeder;
use Database\Seeders\Crm\RedeSeeder;
use Database\Seeders\Crm\RegiaoSeeder;
use Database\Seeders\Crm\TmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminEmpresarialScopeSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_empresarial_scope_seeder_populates_groups_context_and_is_idempotent(): void
    {
        $this->seedRequiredData();

        $managedGroups = $this->managedGroups();
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        $this->assertNotNull($admin->pessoa_uuid);
        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $admin->pessoa_uuid,
            'cpf_cnpj' => '11144477735',
            'pf_pj' => 'PF',
        ]);

        $this->assertSame(
            ['E-COMMERCE', 'FILIAIS', 'FRANQUIAS', 'LOGISTICA', 'MATRIZ', 'POSTOS'],
            $managedGroups->keys()->sort()->values()->all()
        );

        $linkedAdminGroupUuids = DB::table('autorizacao.usuario_empresarial_grupo')
            ->where('usuario_uuid', $admin->uuid)
            ->whereIn('grupo_empresarial_uuid', $managedGroups->values()->all())
            ->pluck('grupo_empresarial_uuid')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->sort()
            ->values()
            ->all();

        $this->assertSame(
            $managedGroups->values()->sort()->values()->all(),
            $linkedAdminGroupUuids
        );

        $scopeCounts = $this->scopeCountsByGroupName();
        $this->assertSame(1, $scopeCounts['MATRIZ']);
        $this->assertSame(2, $scopeCounts['FILIAIS']);
        $this->assertGreaterThan(0, $scopeCounts['FRANQUIAS']);
        $this->assertGreaterThan(0, $scopeCounts['E-COMMERCE']);
        $this->assertGreaterThan(0, $scopeCounts['LOGISTICA']);
        $this->assertGreaterThan(0, $scopeCounts['POSTOS']);

        $remainingEmpresaCount = count(array_diff(
            $this->eligiblePessoaUuidsByFlag('empresa'),
            $this->requiredEmpresaPessoaUuids()
        ));

        $this->assertSame(
            $remainingEmpresaCount,
            $scopeCounts['FRANQUIAS'] + $scopeCounts['E-COMMERCE']
        );

        $duplicateCompanyPessoaUuids = DB::table('autorizacao.grupo_empresarial as ge')
            ->join('autorizacao.grupo_empresarial_grupo as geg', 'geg.uuid', '=', 'ge.grupo_empresarial_uuid')
            ->whereIn('geg.nome', ['MATRIZ', 'FILIAIS', 'FRANQUIAS', 'E-COMMERCE'])
            ->groupBy('ge.pessoa_uuid')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('ge.pessoa_uuid')
            ->all();

        $this->assertSame([], $duplicateCompanyPessoaUuids);

        $contextPayload = app(UserAuthContextService::class)->availableContextsPayload($admin->fresh());

        $this->assertGreaterThan(0, $contextPayload['total_opcoes']);
        $this->assertCount(6, $contextPayload['grupos']);
        $this->assertSame(
            ['E-COMMERCE', 'FILIAIS', 'FRANQUIAS', 'LOGISTICA', 'MATRIZ', 'POSTOS'],
            collect($contextPayload['grupos'])
                ->pluck('grupo_nome')
                ->sort()
                ->values()
                ->all()
        );
        $this->assertTrue(
            collect($contextPayload['grupos'])
                ->every(fn (array $grupo): bool => ($grupo['pessoas'] ?? []) !== [])
        );

        $scopeSnapshotBefore = $this->scopeSnapshot($managedGroups->values()->all());
        $adminPivotSnapshotBefore = $this->adminPivotSnapshot($admin->uuid, $managedGroups->values()->all());

        DB::table('autorizacao.pessoa_juridica_negada')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $admin->uuid,
            'pessoa_uuid' => $this->requiredEmpresaPessoaUuids()[0],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seed(AdminEmpresarialScopeSeeder::class);

        $this->assertSame(
            $scopeSnapshotBefore,
            $this->scopeSnapshot($managedGroups->values()->all())
        );
        $this->assertSame(
            $adminPivotSnapshotBefore,
            $this->adminPivotSnapshot($admin->uuid, $managedGroups->values()->all())
        );
        $this->assertDatabaseCount('autorizacao.pessoa_juridica_negada', 0);
    }

    private function seedRequiredData(): void
    {
        $this->seed([
            AdminUserSeeder::class,
            EstadoSeeder::class,
            CidadeSeeder::class,
            RegiaoSeeder::class,
            BandeiraSeeder::class,
            ClassificacaoSeeder::class,
            RedeSeeder::class,
            GrupoEmpresarialSeeder::class,
            TmsSeeder::class,
            GrupoEmpresarialTipoPessoaPermitidoSeeder::class,
            GrupoEmpresarialGrupoSeeder::class,
            PessoaSeeder::class,
            EmpresaSeeder::class,
            AdminEmpresarialScopeSeeder::class,
        ]);
    }

    /**
     * @return Collection<string, string>
     */
    private function managedGroups(): Collection
    {
        return DB::table('autorizacao.grupo_empresarial_grupo')
            ->whereIn('nome', ['MATRIZ', 'FILIAIS', 'FRANQUIAS', 'E-COMMERCE', 'LOGISTICA', 'POSTOS'])
            ->pluck('uuid', 'nome')
            ->mapWithKeys(fn (mixed $uuid, mixed $name): array => [(string) $name => (string) $uuid]);
    }

    /**
     * @return array<string, int>
     */
    private function scopeCountsByGroupName(): array
    {
        return DB::table('autorizacao.grupo_empresarial as ge')
            ->join('autorizacao.grupo_empresarial_grupo as geg', 'geg.uuid', '=', 'ge.grupo_empresarial_uuid')
            ->whereIn('geg.nome', ['MATRIZ', 'FILIAIS', 'FRANQUIAS', 'E-COMMERCE', 'LOGISTICA', 'POSTOS'])
            ->selectRaw('geg.nome, COUNT(*) as total')
            ->groupBy('geg.nome')
            ->pluck('total', 'nome')
            ->mapWithKeys(fn (mixed $total, mixed $name): array => [(string) $name => (int) $total])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function eligiblePessoaUuidsByFlag(string $flag): array
    {
        return DB::table('crm.pessoa')
            ->where('pf_pj', 'PJ')
            ->where('ativo', true)
            ->where($flag, true)
            ->whereNull('deleted_at')
            ->orderBy('nome')
            ->orderBy('cpf_cnpj')
            ->orderBy('uuid')
            ->pluck('uuid')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function requiredEmpresaPessoaUuids(): array
    {
        return DB::table('crm.pessoa')
            ->whereIn('cpf_cnpj', [
                '11.111.111/0001-11',
                '22.222.222/0001-22',
                '33.333.333/0001-33',
            ])
            ->orderBy('cpf_cnpj')
            ->pluck('uuid')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->all();
    }

    /**
     * @param array<int, string> $groupUuids
     * @return array<int, array<string, string>>
     */
    private function scopeSnapshot(array $groupUuids): array
    {
        return DB::table('autorizacao.grupo_empresarial')
            ->whereIn('grupo_empresarial_uuid', $groupUuids)
            ->orderBy('grupo_empresarial_uuid')
            ->orderBy('pessoa_uuid')
            ->get(['uuid', 'grupo_empresarial_uuid', 'pessoa_uuid'])
            ->map(fn (object $row): array => [
                'uuid' => (string) $row->uuid,
                'grupo_empresarial_uuid' => (string) $row->grupo_empresarial_uuid,
                'pessoa_uuid' => (string) $row->pessoa_uuid,
            ])
            ->all();
    }

    /**
     * @param array<int, string> $groupUuids
     * @return array<int, array<string, string>>
     */
    private function adminPivotSnapshot(string $adminUuid, array $groupUuids): array
    {
        return DB::table('autorizacao.usuario_empresarial_grupo')
            ->where('usuario_uuid', $adminUuid)
            ->whereIn('grupo_empresarial_uuid', $groupUuids)
            ->orderBy('grupo_empresarial_uuid')
            ->get(['usuario_uuid', 'grupo_empresarial_uuid'])
            ->map(fn (object $row): array => [
                'usuario_uuid' => (string) $row->usuario_uuid,
                'grupo_empresarial_uuid' => (string) $row->grupo_empresarial_uuid,
            ])
            ->all();
    }
}
