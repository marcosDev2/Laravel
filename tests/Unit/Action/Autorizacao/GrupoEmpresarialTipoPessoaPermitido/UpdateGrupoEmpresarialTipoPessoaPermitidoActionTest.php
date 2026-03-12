<?php

namespace Tests\Unit\Action\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;

use App\Actions\Autorizacao\GrupoEmpresarialTipoPessoaPermitido\UpdateGrupoEmpresarialTipoPessoaPermitidoAction;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpdateGrupoEmpresarialTipoPessoaPermitidoActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_execute_updates_visual_fields_when_tipo_is_not_in_use(): void
    {
        $tipoUuid = (string) Str::uuid();
        $now = now();

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')->insert([
            'uuid' => $tipoUuid,
            'tipo' => 'cliente_eventual',
            'descricao' => 'Descricao antiga',
            'coluna_validacao' => 'cliente',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $action = app(UpdateGrupoEmpresarialTipoPessoaPermitidoAction::class);
        $tipo = $action->execute($tipoUuid, [
            'descricao' => 'Descricao nova',
            'ativo' => false,
        ]);

        $this->assertSame('Descricao nova', $tipo->descricao);
        $this->assertFalse((bool) $tipo->ativo);
        $this->assertDatabaseHas('autorizacao.grupo_empresarial_tipo_pessoa_permitido', [
            'uuid' => $tipoUuid,
            'descricao' => 'Descricao nova',
            'ativo' => false,
        ]);
    }

    public function test_execute_blocks_coluna_validacao_change_when_tipo_is_in_use(): void
    {
        $tipoUuid = (string) Str::uuid();
        $grupoUuid = (string) Str::uuid();
        $now = now();

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')->insert([
            'uuid' => $tipoUuid,
            'tipo' => 'transportadora_local',
            'descricao' => 'Transportadora local',
            'coluna_validacao' => 'transportadora',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $grupoUuid,
            'nome' => 'GRUPO LOGISTICA',
            'tipo_pessoa_permitido_uuid' => $tipoUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Nao e permitido alterar a coluna de validacao');

        $action = app(UpdateGrupoEmpresarialTipoPessoaPermitidoAction::class);
        $action->execute($tipoUuid, [
            'coluna_validacao' => 'posto',
        ]);
    }
}
