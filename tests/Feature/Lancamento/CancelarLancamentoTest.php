<?php

namespace Tests\Feature\Lancamento;

use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CancelarLancamentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancel_route_marks_lancamento_as_cancelado_and_registers_log(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO CANCELAMENTO');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            status: 'L',
            conferido: false,
        );

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/cancelar');

        $response->assertOk()
            ->assertJson([
                'sucesso' => 'Lancamento cancelado com sucesso!',
            ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $lancamentoItemUuid,
            'lancamento_status' => 'C',
        ]);

        $this->assertDatabaseHas('faturamento.conferencia_log', [
            'lancamento_item_uuid' => $lancamentoItemUuid,
            'usuario_uuid' => $user->uuid,
            'acao' => 'C',
        ]);
    }

    public function test_cancel_route_accepts_motivo_reprovacao_uuid_in_body_and_registers_it(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO MOTIVO CANCELAMENTO');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $motivoReprovacaoUuid = $this->createMotivoReprovacao('Divergencia de fechamento');
        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            status: 'L',
            conferido: false,
        );

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/cancelar', [
                'motivo_reprovacao_uuid' => $motivoReprovacaoUuid,
            ]);

        $response->assertOk()
            ->assertJson([
                'sucesso' => 'Lancamento cancelado com sucesso!',
                'motivo_reprovacao_uuid' => $motivoReprovacaoUuid,
            ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $lancamentoItemUuid,
            'motivo_reprovacao_uuid' => $motivoReprovacaoUuid,
        ]);

        $log = DB::table('faturamento.conferencia_log')
            ->where('lancamento_item_uuid', $lancamentoItemUuid)
            ->where('acao', 'C')
            ->first();

        $this->assertNotNull($log);

        $mudancas = $this->decodeMudancas($log->mudancas);

        $motivoAfter = data_get($mudancas, 'motivo_reprovacao_uuid.after')
            ?? data_get($mudancas, 'MOTIVO_REPROVACAO_UUID.AFTER');

        $this->assertSame(
            mb_strtolower($motivoReprovacaoUuid),
            $motivoAfter === null ? null : mb_strtolower((string) $motivoAfter)
        );
    }

    public function test_cancel_route_rejects_invalid_motivo_reprovacao_uuid(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO MOTIVO INVALIDO');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            status: 'L',
            conferido: false,
        );

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/cancelar', [
                'motivo_reprovacao_uuid' => (string) Str::uuid(),
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['motivo_reprovacao_uuid']);
    }

    public function test_cancel_route_returns_error_when_lancamento_is_already_cancelado(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO CANCELADO');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            status: 'C',
            conferido: false,
        );

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/cancelar');

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Lancamento ja cancelado.');
    }

    public function test_cancel_route_returns_error_when_lancamento_is_conferido(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO CONFERIDO');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            status: 'L',
            conferido: true,
        );

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/cancelar');

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Lancamento ja conferido.');
    }

    public function test_cancel_route_returns_error_when_status_is_not_lancado(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO STATUS INVALIDO');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $lancamentoItemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            status: 'A',
            conferido: false,
        );

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/lancamento/'.$lancamentoItemUuid.'/cancelar');

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Status atual nao permite cancelamento.');
    }

    public function test_cancel_route_returns_not_found_when_lancamento_does_not_exist(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/lancamento/'.Str::uuid().'/cancelar');

        $response->assertStatus(404)
            ->assertJsonPath('message', 'Lancamento nao encontrado.');
    }

    public function test_cancel_route_uses_sanctum_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/lancamento/'.Str::uuid().'/cancelar', 'PATCH')
        );

        $this->assertContains('auth:sanctum', $route->gatherMiddleware());
    }

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => preg_replace('/\D/', '', (string) fake()->unique()->numerify('111444777##')),
            'senha' => Hash::make('Senha@123'),
            'email' => fake()->unique()->safeEmail(),
            'nome' => 'Usuario Cancelamento',
            'status' => true,
        ]);
    }

    /**
     * @return array{empresa_uuid: string, pessoa_uuid: string, cpf_cnpj: string}
     */
    private function createPosto(string $nome): array
    {
        $pessoa = Pessoa::factory()->posto()->create([
            'nome' => $nome,
            'ativo' => true,
        ]);

        $empresaUuid = (string) Str::uuid();

        Empresa::create([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoa->uuid,
            'ativo' => true,
        ]);

        return [
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoa->uuid,
            'cpf_cnpj' => (string) DB::table('crm.pessoa')->where('uuid', $pessoa->uuid)->value('cpf_cnpj'),
        ];
    }

    private function createTipoDocumento(string $nome, string $sigla): string
    {
        $uuid = (string) Str::uuid();

        DB::table('faturamento.tipo_documento')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'sigla' => $sigla,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createMotivoReprovacao(string $descricao, bool $ativo = true): string
    {
        $uuid = (string) Str::uuid();

        DB::table('faturamento.motivo_reprovacao')->insert([
            'uuid' => $uuid,
            'descricao' => $descricao,
            'ativo' => $ativo,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createLancamentoItem(
        string $empresaUuid,
        string $tipoDocumentoUuid,
        string $postoCnpj,
        string $status,
        bool $conferido,
    ): string {
        $createdAt = now();
        $lancamentoUuid = (string) Str::uuid();
        $itemUuid = (string) Str::uuid();

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $lancamentoUuid,
            'numero_doc' => 'DOC-'.Str::upper(Str::random(8)),
            'produto_uuid' => (string) Str::uuid(),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        DB::table('lancamento.lancamento_item')->insert([
            'uuid' => $itemUuid,
            'valor' => '123.45',
            'data' => $createdAt,
            'lancamento_beneficiario_status' => $status,
            'lancamento_status' => $status,
            'saldo_residual' => '0',
            'conferido' => $conferido,
            'valor_taxa_posto_transp' => '0',
            'valor_taxa_transportadora' => '0',
            'cnpj_cpf_beneficiario' => $postoCnpj,
            'token' => (string) Str::uuid(),
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'complemento_uuid' => null,
            'empresa_uuid' => $empresaUuid,
            'transportadora_uuid' => null,
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => $lancamentoUuid,
            'data_aprovacao' => $status === 'A' ? $createdAt : null,
            'peso_chegada' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return $itemUuid;
    }

    private function decodeMudancas(mixed $value): array
    {
        $decoded = $value;

        for ($attempt = 0; $attempt < 2; $attempt++) {
            if (! is_string($decoded)) {
                break;
            }

            $normalized = preg_replace('/:\s*NULL\b/i', ':null', $decoded);
            $normalized = preg_replace('/:\s*TRUE\b/i', ':true', $normalized);
            $normalized = preg_replace('/:\s*FALSE\b/i', ':false', $normalized);

            $next = json_decode($normalized, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                break;
            }

            $decoded = $next;
        }

        return is_array($decoded) ? $decoded : [];
    }
}
