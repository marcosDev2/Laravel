<?php

namespace Tests\Feature\Protocolo;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProtocoloFlowTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_recepcao_pretriagem_and_update_flow_work(): void
    {
        $user = $this->createAuthenticatedUser();

        $recepcao = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/recepcao', [
            'quantidade_total' => 3,
            'via_recebimento' => 'BALCAO',
            'nome_entregador' => 'ENTREGADOR TESTE',
            'documento_entregador' => '12345678901',
            'observacoes' => 'Recepcao inicial',
            'envelopes_identificados' => true,
        ]);

        $recepcao->assertCreated()
            ->assertJsonPath('data.status', 'RECEPCIONADO')
            ->assertJsonPath('data.identificado', false);

        $protocoloUuid = $recepcao->json('data.uuid');
        $barcode = $recepcao->json('data.barcode');

        $this->assertSame(13, strlen((string) $barcode));

        $update = $this->actingAs($user, 'sanctum')->putJson("/api/protocolo/recepcao/{$protocoloUuid}", [
            'observacoes' => 'Recepcao atualizada',
            'identificado' => true,
        ]);

        $update->assertOk()
            ->assertJsonPath('data.observacoes', 'RECEPCAO ATUALIZADA')
            ->assertJsonPath('data.recepcao_protocolo.nome_entregador', 'ENTREGADOR TESTE')
            ->assertJsonPath('data.identificado', true);

        $preTriagem = $this->actingAs($user, 'sanctum')->postJson('/api/protocolo/pre-triagem', [
            'item_uuid' => $protocoloUuid,
            'lote_codigo' => 'LOTE-TESTE',
            'origem' => 'PORTAL',
            'entregador' => 'ENTREGADOR TESTE',
            'data_recebimento' => now()->toDateTimeString(),
            'envelopes_registrados' => 2,
            'anexos' => [['nome' => 'arquivo-a.pdf']],
        ]);

        $preTriagem->assertCreated()
            ->assertJsonPath('data.status', 'PRE_TRIAGEM')
            ->assertJsonPath('data.dados_envio.pre_triagem.item_uuid', $protocoloUuid);

        $preTriagemUuid = $preTriagem->json('data.uuid');

        $show = $this->actingAs($user, 'sanctum')->getJson("/api/protocolo/pre-triagem/{$preTriagemUuid}");

        $show->assertOk()
            ->assertJsonPath('data.uuid', $preTriagemUuid);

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
            'codigo' => 'PROTO-TRIAGEM',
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
            'codigo' => 'PROTO-EXP',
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
            'codigo' => 'PROTO-INVALIDO',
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
