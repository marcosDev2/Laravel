<?php

namespace Tests\Unit\Action\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;

use App\Actions\Autorizacao\GrupoEmpresarialTipoPessoaPermitido\CreateGrupoEmpresarialTipoPessoaPermitidoAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateGrupoEmpresarialTipoPessoaPermitidoActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_execute_creates_tipo_pessoa_permitido(): void
    {
        $action = app(CreateGrupoEmpresarialTipoPessoaPermitidoAction::class);

        $tipo = $action->execute([
            'tipo' => 'cliente_vip',
            'descricao' => 'Cliente VIP',
            'coluna_validacao' => 'cliente',
        ]);

        $this->assertDatabaseHas('autorizacao.grupo_empresarial_tipo_pessoa_permitido', [
            'uuid' => $tipo->uuid,
            'tipo' => 'cliente_vip',
            'descricao' => 'Cliente VIP',
            'coluna_validacao' => 'cliente',
            'ativo' => true,
        ]);
    }
}
