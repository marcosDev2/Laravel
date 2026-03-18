<?php

namespace Tests\Unit\Action\Autorizacao\GrupoEmpresarialGrupo;

use App\Actions\Autorizacao\GrupoEmpresarialGrupo\UpdateGrupoEmpresarialGrupoAction;
use App\Models\Autorizacao\GrupoEmpresarial;
use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpdateGrupoEmpresarialGrupoActionTest extends TestCase
{
    use RefreshDatabase;

    private UpdateGrupoEmpresarialGrupoAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app(UpdateGrupoEmpresarialGrupoAction::class);
    }

    public function test_execute_updates_group_fields_without_changing_empresas_when_pessoa_uuids_is_missing(): void
    {
        $grupo = GrupoEmpresarialGrupo::query()->create([
            'uuid' => (string) Str::uuid(),
            'nome' => 'GRUPO TESTE',
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => (string) Str::uuid(),
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        $this->action->execute($grupo->uuid, [
            'nome' => 'GRUPO ALTERADO',
        ]);

        $this->assertDatabaseHas('autorizacao.grupo_empresarial_grupo', [
            'uuid' => $grupo->uuid,
            'nome' => 'GRUPO ALTERADO',
        ]);

        $this->assertEquals(
            1,
            DB::table('autorizacao.grupo_empresarial')
                ->where('grupo_empresarial_uuid', $grupo->uuid)
                ->count()
        );
    }

    public function test_execute_syncs_empresas_when_pessoa_uuids_is_present(): void
    {
        $grupo = GrupoEmpresarialGrupo::query()->create([
            'uuid' => (string) Str::uuid(),
            'nome' => 'GRUPO TESTE',
        ]);

        $pessoaMantidaUuid = (string) Str::uuid();
        $pessoaRemovidaUuid = (string) Str::uuid();
        $pessoaAdicionadaUuid = (string) Str::uuid();

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $pessoaMantidaUuid,
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $pessoaRemovidaUuid,
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        $this->action->execute($grupo->uuid, [
            'nome' => 'GRUPO ALTERADO',
            'pessoa_uuids' => [$pessoaMantidaUuid, $pessoaAdicionadaUuid],
        ]);

        $this->assertDatabaseHas('autorizacao.grupo_empresarial', [
            'pessoa_uuid' => $pessoaMantidaUuid,
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        $this->assertDatabaseHas('autorizacao.grupo_empresarial', [
            'pessoa_uuid' => $pessoaAdicionadaUuid,
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        $this->assertDatabaseMissing('autorizacao.grupo_empresarial', [
            'pessoa_uuid' => $pessoaRemovidaUuid,
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);
    }
}
