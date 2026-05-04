<?php

namespace Tests\Feature\Protocolo;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProtocoloFlowTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_recepcao_and_update_flow_work(): void
    {
        $user = $this->createAuthenticatedUser();

        $sent = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/pre-triagem', [
            'lote_codigo' => 'LOTE-TESTE',
            'origem' => 'PORTAL',
            'entregador' => 'ENTREGADOR TESTE',
            'data_recebimento' => now()->toDateTimeString(),
            'envelopes_registrados' => 2,
            'anexos' => [['nome' => 'arquivo-a.pdf']],
        ]);

        $sent->assertCreated()
            ->assertJsonPath('data.status', 'PRE_TRIAGEM');

        $protocoloUuid = $sent->json('data.uuid');
        $barcode = (string) $sent->json('data.barcode');

        $recepcao = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/recepcao', [
            'quantidade_total' => 3,
            'via_recebimento' => 'BALCAO',
            'nome_entregador' => 'ENTREGADOR TESTE',
            'documento_entregador' => '12345678901',
            'observacoes' => 'Recepcao inicial',
            'envelopes_identificados' => [$barcode],
        ]);

        $recepcao->assertCreated()
            ->assertJsonPath('data.0.uuid', $protocoloUuid)
            ->assertJsonPath('data.0.status', 'RECEPCIONADO')
            ->assertJsonPath('data.0.identificado', true);

        $barcode = $recepcao->json('data.0.barcode');
        $this->assertSame(13, strlen((string) $barcode));

        $update = $this->actingAs($user, 'sanctum')->putJson("/api/protocolo/recepcao/{$protocoloUuid}", [
            'observacoes' => 'Recepcao atualizada',
            'identificado' => true,
        ]);

        $update->assertOk()
            ->assertJsonPath('data.observacoes', 'RECEPCAO ATUALIZADA')
            ->assertJsonPath('data.recepcao_protocolo.nome_entregador', 'ENTREGADOR TESTE')
            ->assertJsonPath('data.identificado', true);

        $show = $this->actingAs($user, 'sanctum')->getJson("/api/protocolo/recepcao/{$protocoloUuid}");

        $show->assertOk()
            ->assertJsonPath('data.uuid', $protocoloUuid);

        $index = $this->actingAs($user, 'sanctum')->getJson('/api/protocolo/recepcao');

        $index->assertOk()
            ->assertJsonStructure([
                'data' => [
                    [
                        'uuid',
                        'codigo',
                        'lote_codigo',
                        'barcode',
                        'status',
                        'criado_em',
                    ],
                ],
            ]);
    }

    public function test_triagem_expedicao_and_finalizacao_flow_work(): void
    {
        $user = $this->createAuthenticatedUser();

        $triagem = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/triagem', [
            'codigo' => 'TRIAGEM',
            'barcode' => '7891234567890',
            'remetente' => 'REMENTENTE TESTE',
            'documents' => [['numero' => 'DOC-1']],
        ]);

        $triagem->assertCreated()
            ->assertJsonPath('data.status', 'TRIAGEM')
            ->assertJsonPath('data.dados_envio.triagem.documents.0.numero', 'DOC-1')
            ->assertJsonPath('data.remetente', 'REMENTENTE TESTE');

        $triagemCodigo = $triagem->json('data.codigo');

        $triagemIndex = $this->actingAs($user, 'sanctum')->getJson('/api/protocolo/triagem');

        $triagemIndex->assertOk()
            ->assertJsonPath('data.0.remetente', 'REMENTENTE TESTE');

        $triagemDocumentos = $this->actingAs($user, 'sanctum')->getJson('/api/protocolo/triagem/documentos-extras?codigo=' . $triagemCodigo);

        $triagemDocumentos->assertOk()
            ->assertJsonPath('data.0.numero', 'DOC-1');

        $expedicao = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/expedicao', [
            'codigo' => 'EXP',
            'barcode' => '7891234567891',
            'documents' => [['numero' => 'DOC-2']],
            'quantidade_documentos' => 1,
        ]);

        $expedicao->assertCreated()
            ->assertJsonPath('data.status', 'EXPEDICAO')
            ->assertJsonPath('data.quantidade_documentos', 1)
            ->assertJsonPath('data.dados_envio.expedicao.documents.0.numero', 'DOC-2');

        $expedicaoCodigo = $expedicao->json('data.codigo');

        $expedicaoDocumentos = $this->actingAs($user, 'sanctum')->getJson('/api/protocolo/expedicao/documentos-extras?codigo=' . $expedicaoCodigo);

        $expedicaoDocumentos->assertOk()
            ->assertJsonPath('data.0.numero', 'DOC-2');

        $expedicaoUuid = $expedicao->json('data.uuid');
        $expedicaoCodigo = $expedicao->json('data.codigo');

        $finalizar = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/finalizacao/finalizar', [
            'uuids' => [$expedicaoUuid],
        ]);

        $finalizar->assertOk()
            ->assertJsonPath('updated', 1);

        $chegada = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/finalizacao/registrar-chegada', [
            'codes' => [$expedicaoCodigo],
        ]);

        $chegada->assertOk()
            ->assertJsonPath('updated', 1);

        $buscar = $this->actingAs($user, 'sanctum')->getJson('/api/protocolo/finalizacao/por-codigo?codigo=' . $expedicaoCodigo);

        $buscar->assertOk()
            ->assertJsonPath('data.codigo', $expedicaoCodigo);
    }

    public function test_codigo_barras_existe_returns_boolean_for_select(): void
    {
        $user = $this->createAuthenticatedUser();

        $created = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/pre-triagem', [
            'origem' => 'POSTO',
            'entregador' => 'ENTREGADOR TESTE',
            'envelopes_registrados' => 1,
        ]);

        $created->assertCreated();

        $barcode = (string) $created->json('data.barcode');

        $exists = $this->actingAs($user, 'sanctum')
            ->getJson('/api/protocolo/codigos-barras/existe?codigo=' . $barcode);

        $exists->assertOk()
            ->assertJsonPath('data.codigo', $barcode)
            ->assertJsonPath('data.exists', true);

        $missing = $this->actingAs($user, 'sanctum')
            ->getJson('/api/protocolo/codigos-barras/existe?codigo=0000000000000');

        $missing->assertOk()
            ->assertJsonPath('data.codigo', '0000000000000')
            ->assertJsonPath('data.exists', false);

        $invalid = $this->actingAs($user, 'sanctum')
            ->getJson('/api/protocolo/codigos-barras/existe?codigo=000001');

        $invalid->assertUnprocessable()
            ->assertJsonValidationErrors(['codigo']);
    }

    public function test_recepcao_with_identified_protocol_sequence_is_rejected(): void
    {
        $user = $this->createAuthenticatedUser();

        $sent = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/pre-triagem', [
            'origem' => 'POSTO',
            'entregador' => 'ENTREGADOR TESTE',
            'envelopes_registrados' => 1,
        ]);

        $sent->assertCreated()
            ->assertJsonPath('data.status', 'PRE_TRIAGEM');

        $protocoloUuid = $sent->json('data.uuid');
        $sequence = (string) $sent->json('data.codigo');

        $recepcao = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/recepcao', [
            'quantidade_total' => 3,
            'via_recebimento' => 'coleta',
            'nome_entregador' => 'Felipe Valota',
            'documento_entregador' => '',
            'funcionario_responsavel_uuid' => $user->uuid,
            'observacoes' => '',
            'envelopes_identificados' => [$sequence],
        ]);

        $recepcao->assertUnprocessable()
            ->assertJsonValidationErrors(['envelopes_identificados.0']);

        $this->assertDatabaseHas('protocolo.protocolo', [
            'uuid' => $protocoloUuid,
            'status' => 'PRE_TRIAGEM',
        ]);

        $this->assertSame(0, DB::table('protocolo.recepcao_protocolo')->count());
    }

    public function test_recepcao_with_identified_protocol_barcode_updates_sent_protocols(): void
    {
        $user = $this->createAuthenticatedUser();

        $sent = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/pre-triagem', [
            'origem' => 'POSTO',
            'entregador' => 'ENTREGADOR TESTE',
            'envelopes_registrados' => 1,
        ]);

        $sent->assertCreated()
            ->assertJsonPath('data.status', 'PRE_TRIAGEM');

        $protocoloUuid = $sent->json('data.uuid');
        $sequence = (string) $sent->json('data.codigo');
        $barcode = (string) $sent->json('data.barcode');

        $recepcao = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/recepcao', [
            'quantidade_total' => 3,
            'via_recebimento' => 'coleta',
            'nome_entregador' => 'Felipe Valota',
            'documento_entregador' => '',
            'funcionario_responsavel_uuid' => $user->uuid,
            'observacoes' => '',
            'envelopes_identificados' => [$barcode],
        ]);

        $recepcao->assertCreated()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $protocoloUuid)
            ->assertJsonPath('data.0.status', 'RECEPCIONADO')
            ->assertJsonPath('data.0.identificado', true)
            ->assertJsonPath('data.0.recepcao_protocolo.nome_entregador', 'FELIPE VALOTA')
            ->assertJsonPath('data.0.recepcao_protocolo.envelopes_identificados', true)
            ->assertJsonPath('data.0.dados_envio.recepcao.envelopes_identificados.0', $barcode)
            ->assertJsonPath('data.0.dados_envio.recepcao.envelope_identificado', $barcode)
            ->assertJsonPath('data.0.dados_envio.recepcao.codigo_identificado', $sequence);

        $this->assertDatabaseHas('protocolo.protocolo', [
            'uuid' => $protocoloUuid,
            'status' => 'RECEPCIONADO',
            'identificado' => true,
        ]);
    }

    public function test_recepcao_with_identified_protocol_barcodes_fails_all_when_any_protocol_is_missing(): void
    {
        $user = $this->createAuthenticatedUser();

        $sent = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/pre-triagem', [
            'origem' => 'POSTO',
            'entregador' => 'ENTREGADOR TESTE',
            'envelopes_registrados' => 1,
        ]);

        $sent->assertCreated();

        $protocoloUuid = $sent->json('data.uuid');
        $barcode = (string) $sent->json('data.barcode');

        $recepcao = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/recepcao', [
            'quantidade_total' => 3,
            'via_recebimento' => 'coleta',
            'nome_entregador' => 'Felipe Valota',
            'funcionario_responsavel_uuid' => $user->uuid,
            'envelopes_identificados' => [$barcode, '9999999999999'],
        ]);

        $recepcao->assertUnprocessable()
            ->assertJsonValidationErrors(['envelopes_identificados']);

        $this->assertDatabaseHas('protocolo.protocolo', [
            'uuid' => $protocoloUuid,
            'status' => 'PRE_TRIAGEM',
        ]);

        $this->assertSame(0, DB::table('protocolo.recepcao_protocolo')->count());
    }

    public function test_flow_requests_reject_unknown_foreign_keys(): void
    {
        $user = $this->createAuthenticatedUser();

        $recepcao = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/recepcao', [
            'quantidade_total' => 1,
            'funcionario_responsavel_uuid' => (string) Str::uuid(),
        ]);

        $recepcao->assertUnprocessable()
            ->assertJsonValidationErrors(['funcionario_responsavel_uuid']);

        $expedicao = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/expedicao', [
            'codigo' => 'INVALIDO',
            'barcode' => '7891234567890',
            'transportadora_uuid' => (string) Str::uuid(),
            'quantidade_documentos' => 1,
        ]);

        $expedicao->assertUnprocessable()
            ->assertJsonValidationErrors(['transportadora_uuid']);
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('protocolo-fluxo-%d@example.com', self::$sequence),
            'nome' => 'USUARIO PROTOCOLO FLUXO ' . self::$sequence,
            'cpf' => str_pad((string) (39000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }
}
