<?php

namespace Tests\Unit\Action\Autorizacao\GrupoEmpresarialGrupo;

use App\Actions\Autorizacao\GrupoEmpresarialGrupo\CreateGrupoEmpresarialGrupoAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CreateGrupoEmpresarialGrupoActionTest extends TestCase
{
    use RefreshDatabase;

    private CreateGrupoEmpresarialGrupoAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app(CreateGrupoEmpresarialGrupoAction::class);
    }

    public function test_execute_creates_grupo_empresarial_grupo_without_empresas(): void
    {
        $grupo = $this->action->execute([
            'nome' => 'GRUPO TESTE',
        ]);

        $this->assertDatabaseHas('autorizacao.grupo_empresarial_grupo', [
            'uuid' => $grupo->uuid,
            'nome' => 'GRUPO TESTE',
        ]);

        $this->assertEquals(
            0,
            DB::table('autorizacao.grupo_empresarial')
                ->where('grupo_empresarial_uuid', $grupo->uuid)
                ->count()
        );
    }

    public function test_execute_creates_grupo_empresarial_grupo_with_empresas(): void
    {
        $pessoaUuidA = (string) Str::uuid();
        $pessoaUuidB = (string) Str::uuid();

        $grupo = $this->action->execute([
            'nome' => 'GRUPO COM EMPRESAS',
            'pessoa_uuids' => [$pessoaUuidA, $pessoaUuidB],
        ]);

        $this->assertDatabaseHas('autorizacao.grupo_empresarial_grupo', [
            'uuid' => $grupo->uuid,
            'nome' => 'GRUPO COM EMPRESAS',
        ]);

        $this->assertDatabaseHas('autorizacao.grupo_empresarial', [
            'pessoa_uuid' => $pessoaUuidA,
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        $this->assertDatabaseHas('autorizacao.grupo_empresarial', [
            'pessoa_uuid' => $pessoaUuidB,
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        $this->assertEquals(
            2,
            DB::table('autorizacao.grupo_empresarial')
                ->where('grupo_empresarial_uuid', $grupo->uuid)
                ->count()
        );
    }

    public function test_execute_allows_same_pessoa_in_multiple_groups(): void
    {
        $pessoaUuid = (string) Str::uuid();

        $grupoA = $this->action->execute([
            'nome' => 'GRUPO A',
            'pessoa_uuids' => [$pessoaUuid],
        ]);

        $grupoB = $this->action->execute([
            'nome' => 'GRUPO B',
            'pessoa_uuids' => [$pessoaUuid],
        ]);

        $this->assertDatabaseHas('autorizacao.grupo_empresarial', [
            'pessoa_uuid' => $pessoaUuid,
            'grupo_empresarial_uuid' => $grupoA->uuid,
        ]);

        $this->assertDatabaseHas('autorizacao.grupo_empresarial', [
            'pessoa_uuid' => $pessoaUuid,
            'grupo_empresarial_uuid' => $grupoB->uuid,
        ]);
    }
}
