<?php

namespace Tests\Feature\Lancamento;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DeleteLancamentoAnexosTest extends TestCase
{
    public function test_remove_apenas_o_anexo_especifico_do_item_informado_pelo_nome_original(): void
    {
        Storage::fake(config('filesystems.default'));

        $numeroDoc = 'DOC-DELETE-'.Str::upper(Str::random(8));
        $lancamentoUuid = $this->createLancamento($numeroDoc);
        $itemAlvoUuid = $this->createLancamentoItem($lancamentoUuid, 'L');
        $outroItemUuid = $this->createLancamentoItem($lancamentoUuid, 'L');

        $anexoAlvoUuid = (string) Str::uuid();
        $anexoOutroUuid = (string) Str::uuid();
        $pathAlvo = "lancamento/anexo-edicao/{$itemAlvoUuid}/comprovante-alvo.pdf";
        $pathOutro = "lancamento/anexo-edicao/{$outroItemUuid}/comprovante-outro.pdf";

        Storage::disk(config('filesystems.default'))->put($pathAlvo, 'file-target');
        Storage::disk(config('filesystems.default'))->put($pathOutro, 'file-other');

        DB::table('lancamento.lancamento_anexos')->insert([
            [
                'uuid' => $anexoAlvoUuid,
                'parcelamento_serial' => $numeroDoc,
                'data_anexo' => now()->toDateString(),
                'usuario_anexo' => (string) Str::uuid(),
                'anexo' => json_encode([
                    'original_name' => 'comprovante-alvo.pdf',
                    'stored_name' => 'comprovante-alvo.pdf',
                    'path' => $pathAlvo,
                    'disk' => (string) config('filesystems.default'),
                    'mime' => 'application/pdf',
                    'size' => 200,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid' => $anexoOutroUuid,
                'parcelamento_serial' => $numeroDoc,
                'data_anexo' => now()->toDateString(),
                'usuario_anexo' => (string) Str::uuid(),
                'anexo' => json_encode([
                    'original_name' => 'comprovante-outro.pdf',
                    'stored_name' => 'comprovante-outro.pdf',
                    'path' => $pathOutro,
                    'disk' => (string) config('filesystems.default'),
                    'mime' => 'application/pdf',
                    'size' => 220,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->deleteJson("/api/lancamento/{$itemAlvoUuid}/anexos", [
            'nome_original' => 'comprovante-alvo.pdf',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Anexo removido com sucesso.');

        $this->assertDatabaseMissing('lancamento.lancamento_anexos', [
            'uuid' => $anexoAlvoUuid,
        ]);
        $this->assertDatabaseHas('lancamento.lancamento_anexos', [
            'uuid' => $anexoOutroUuid,
        ]);
        Storage::disk(config('filesystems.default'))->assertMissing($pathAlvo);
        Storage::disk(config('filesystems.default'))->assertExists($pathOutro);
    }

    public function test_retorna_404_quando_nome_original_nao_existe_para_o_item(): void
    {
        $lancamentoUuid = $this->createLancamento('DOC-DELETE-EMPTY-'.Str::upper(Str::random(8)));
        $itemUuid = $this->createLancamentoItem($lancamentoUuid, 'L');

        $response = $this->deleteJson('/api/lancamento/'.$itemUuid.'/anexos', [
            'nome_original' => 'nao-existe.pdf',
        ]);

        $response->assertNotFound();
    }

    public function test_retorna_404_quando_item_nao_existe(): void
    {
        $response = $this->deleteJson('/api/lancamento/'.Str::uuid().'/anexos', [
            'nome_original' => 'comprovante.pdf',
        ]);

        $response->assertNotFound();
    }

    public function test_rejeita_exclusao_quando_status_nao_permitido(): void
    {
        $lancamentoUuid = $this->createLancamento('DOC-DELETE-BLOCK-'.Str::upper(Str::random(8)));
        $itemUuid = $this->createLancamentoItem($lancamentoUuid, 'A');
        $anexoUuid = (string) Str::uuid();
        $path = "lancamento/anexo-edicao/{$itemUuid}/comprovante-bloqueado.pdf";

        Storage::fake(config('filesystems.default'));
        Storage::disk(config('filesystems.default'))->put($path, 'blocked-file');

        DB::table('lancamento.lancamento_anexos')->insert([
            'uuid' => $anexoUuid,
            'parcelamento_serial' => DB::table('lancamento.lancamento')->where('uuid', $lancamentoUuid)->value('numero_doc'),
            'data_anexo' => now()->toDateString(),
            'usuario_anexo' => (string) Str::uuid(),
            'anexo' => json_encode([
                'original_name' => 'comprovante-bloqueado.pdf',
                'stored_name' => 'comprovante-bloqueado.pdf',
                'path' => $path,
                'disk' => (string) config('filesystems.default'),
                'mime' => 'application/pdf',
                'size' => 220,
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->deleteJson("/api/lancamento/{$itemUuid}/anexos", [
            'nome_original' => 'comprovante-bloqueado.pdf',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['lancamento_item_uuid'])
            ->assertJsonPath('errors.lancamento_item_uuid.0', 'So e permitido excluir anexos de lancamentos com status Lancado, Reprovado ou Pendente em anexo.');
    }

    public function test_retorna_422_quando_nome_original_nao_for_informado(): void
    {
        $lancamentoUuid = $this->createLancamento('DOC-DELETE-REQUIRED-'.Str::upper(Str::random(8)));
        $itemUuid = $this->createLancamentoItem($lancamentoUuid, 'L');

        $response = $this->deleteJson("/api/lancamento/{$itemUuid}/anexos", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nome_original']);
    }

    private function createLancamento(string $numeroDoc): string
    {
        $uuid = (string) Str::uuid();

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $uuid,
            'numero_doc' => $numeroDoc,
            'produto_uuid' => (string) Str::uuid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createLancamentoItem(string $lancamentoUuid, string $status): string
    {
        $uuid = (string) Str::uuid();
        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $tipoDocumentoUuid = (string) Str::uuid();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => (string) random_int(10000000000000, 99999999999999),
            'pf_pj' => 'PJ',
            'nome' => 'POSTO DELETE ANEXO TESTE',
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => true,
            'prospect' => false,
            'socio' => false,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('crm.empresa')->insert([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('faturamento.tipo_documento')->insert([
            'uuid' => $tipoDocumentoUuid,
            'nome' => 'SALDO',
            'sigla' => 'SD',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.lancamento_item')->insert([
            'uuid' => $uuid,
            'valor' => '10.00',
            'data' => now(),
            'lancamento_beneficiario_status' => $status,
            'lancamento_status' => $status,
            'saldo_residual' => '0',
            'conferido' => false,
            'valor_taxa_posto_transp' => '0',
            'valor_taxa_transportadora' => '0',
            'cnpj_cpf_beneficiario' => (string) DB::table('crm.pessoa')->where('uuid', $pessoaUuid)->value('cpf_cnpj'),
            'token' => (string) Str::uuid(),
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'complemento_uuid' => null,
            'empresa_uuid' => $empresaUuid,
            'transportadora_uuid' => null,
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => $lancamentoUuid,
            'data_aprovacao' => null,
            'peso_chegada' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }
}
