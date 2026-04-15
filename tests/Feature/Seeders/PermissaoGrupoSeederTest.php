<?php

namespace Tests\Feature\Seeders;

use Database\Seeders\Autorizacao\GrupoEmpresarialTipoPessoaPermitidoSeeder;
use Database\Seeders\Autorizacao\PermissaoGrupoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PermissaoGrupoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_permissao_grupo_seeder_populates_types_for_all_seeded_groups(): void
    {
        $this->seed([
            GrupoEmpresarialTipoPessoaPermitidoSeeder::class,
            PermissaoGrupoSeeder::class,
        ]);

        $grupos = DB::table('autorizacao.permissao_grupo')
            ->select('grupo_nome', 'tipo_pessoa_permitido_uuid')
            ->orderBy('grupo_nome')
            ->get();

        $this->assertCount(8, $grupos);

        $this->assertSame(
            null,
            DB::table('autorizacao.permissao_grupo')->where('grupo_nome', 'ROOT ADMIN')->value('tipo_pessoa_permitido_uuid')
        );

        $empresaTypeUuid = DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', 'empresa')
            ->value('uuid');

        $postoTypeUuid = DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', 'posto')
            ->value('uuid');

        $this->assertSame(
            $empresaTypeUuid,
            DB::table('autorizacao.permissao_grupo')->where('grupo_nome', 'ADMIN')->value('tipo_pessoa_permitido_uuid')
        );

        $this->assertSame(
            $postoTypeUuid,
            DB::table('autorizacao.permissao_grupo')->where('grupo_nome', 'OPERACIONAL')->value('tipo_pessoa_permitido_uuid')
        );
    }
}
