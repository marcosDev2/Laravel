<?php

namespace Tests\Unit\Action\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;

use App\Actions\Autorizacao\GrupoEmpresarialTipoPessoaPermitido\DeleteGrupoEmpresarialTipoPessoaPermitidoAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DeleteGrupoEmpresarialTipoPessoaPermitidoActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_execute_only_inactivates_tipo(): void
    {
        $tipoUuid = (string) Str::uuid();
        $now = now();

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')->insert([
            'uuid' => $tipoUuid,
            'tipo' => 'fornecedor_regional',
            'descricao' => 'Fornecedor regional',
            'coluna_validacao' => 'fornecedor',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $action = app(DeleteGrupoEmpresarialTipoPessoaPermitidoAction::class);
        $action->execute($tipoUuid);

        $this->assertDatabaseHas('autorizacao.grupo_empresarial_tipo_pessoa_permitido', [
            'uuid' => $tipoUuid,
            'ativo' => false,
        ]);
    }
}
