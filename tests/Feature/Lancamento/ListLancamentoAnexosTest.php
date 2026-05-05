<?php

namespace Tests\Feature\Lancamento;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ListLancamentoAnexosTest extends TestCase
{
    public function test_lista_anexos_do_item_de_lancamento_existente(): void
    {
        Storage::fake(config('filesystems.default'));

        $numeroDoc = 'DOC-ANEXOS-'.Str::upper(Str::random(8));
        $lancamentoUuid = $this->createLancamento($numeroDoc);
        $itemUuid = $this->createLancamentoItem($lancamentoUuid);
        $anexoUuid = (string) Str::uuid();
        $path = "doc-frete/lancamento-item/{$itemUuid}/stored-banner.png";

        Storage::disk(config('filesystems.default'))->put($path, 'fake-image-content');

        DB::table('lancamento.lancamento_anexos')->insert([
            'uuid' => $anexoUuid,
            'parcelamento_serial' => $numeroDoc,
            'data_anexo' => now()->toDateString(),
            'usuario_anexo' => (string) Str::uuid(),
            'anexo' => json_encode([
                'original_name' => 'banner ly.png',
                'stored_name' => 'stored-banner.png',
                'path' => $path,
                'disk' => (string) config('filesystems.default'),
                'mime' => 'image/png',
                'size' => 245760,
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson("/api/lancamento/{$itemUuid}/anexos");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $anexoUuid)
            ->assertJsonPath('data.0.nome_original', 'banner ly.png')
            ->assertJsonPath('data.0.mime_type', 'image/png')
            ->assertJsonPath('data.0.tamanho', 245760);

        $payload = $response->json('data.0');

        $this->assertSame([
            'uuid',
            'nome_original',
            'mime_type',
            'tamanho',
            'preview_url',
            'download_url',
        ], array_keys($payload));
        $this->assertSame(
            "/api/lancamento/{$itemUuid}/anexos/{$anexoUuid}/preview",
            $payload['preview_url']
        );
        $this->assertSame(
            "/api/lancamento/{$itemUuid}/anexos/{$anexoUuid}/download",
            $payload['download_url']
        );
        $this->assertStringNotContainsString($path, json_encode($payload, JSON_THROW_ON_ERROR));
        $this->assertArrayNotHasKey('anexo', $payload);
        $this->assertArrayNotHasKey('path', $payload);
        $this->assertArrayNotHasKey('stored_name', $payload);
        $this->assertArrayNotHasKey('usuario_anexo', $payload);
        $this->assertArrayNotHasKey('created_at', $payload);
        $this->assertArrayNotHasKey('updated_at', $payload);
    }

    public function test_nao_lista_anexo_de_outro_item_do_mesmo_documento(): void
    {
        Storage::fake(config('filesystems.default'));

        $numeroDoc = 'DOC-OUTRO-ITEM-'.Str::upper(Str::random(8));
        $lancamentoUuid = $this->createLancamento($numeroDoc);
        $itemSemAnexoUuid = $this->createLancamentoItem($lancamentoUuid);
        $itemComAnexoUuid = $this->createLancamentoItem($lancamentoUuid);
        $anexoUuid = (string) Str::uuid();
        $path = "lancamento/anexo-consumo/{$itemComAnexoUuid}/comprovante.pdf";

        Storage::disk(config('filesystems.default'))->put($path, 'fake-pdf-content');

        DB::table('lancamento.lancamento_anexos')->insert([
            'uuid' => $anexoUuid,
            'parcelamento_serial' => $numeroDoc,
            'data_anexo' => now()->toDateString(),
            'usuario_anexo' => (string) Str::uuid(),
            'anexo' => 'comprovante.pdf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson("/api/lancamento/{$itemSemAnexoUuid}/anexos");

        $response->assertOk()
            ->assertExactJson([
                'data' => [],
            ]);
    }

    public function test_retorna_data_vazio_quando_item_nao_tem_anexos(): void
    {
        Storage::fake(config('filesystems.default'));

        $lancamentoUuid = $this->createLancamento('DOC-SEM-ANEXOS-'.Str::upper(Str::random(8)));
        $itemUuid = $this->createLancamentoItem($lancamentoUuid);

        $response = $this->getJson("/api/lancamento/{$itemUuid}/anexos");

        $response->assertOk()
            ->assertExactJson([
                'data' => [],
            ]);
    }

    public function test_retorna_404_quando_item_nao_existe(): void
    {
        $response = $this->getJson('/api/lancamento/'.Str::uuid().'/anexos');

        $response->assertNotFound();
    }

    public function test_preview_do_anexo_com_metadados_json_funciona(): void
    {
        Storage::fake(config('filesystems.default'));

        $numeroDoc = 'DOC-PREVIEW-'.Str::upper(Str::random(8));
        $lancamentoUuid = $this->createLancamento($numeroDoc);
        $itemUuid = $this->createLancamentoItem($lancamentoUuid);
        $anexoUuid = (string) Str::uuid();
        $path = "lancamento/anexo-edicao/{$itemUuid}/stored-banner.png";

        Storage::disk(config('filesystems.default'))->put($path, 'fake-image-content');

        DB::table('lancamento.lancamento_anexos')->insert([
            'uuid' => $anexoUuid,
            'parcelamento_serial' => $numeroDoc,
            'data_anexo' => now()->toDateString(),
            'usuario_anexo' => (string) Str::uuid(),
            'anexo' => json_encode([
                'original_name' => 'banner.png',
                'stored_name' => 'stored-banner.png',
                'path' => $path,
                'disk' => (string) config('filesystems.default'),
                'mime' => 'image/png',
                'size' => 128,
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get("/api/lancamento/{$itemUuid}/anexos/{$anexoUuid}/preview");

        $response->assertOk();
        $this->assertStringContainsString('inline; filename="banner.png"', (string) $response->headers->get('content-disposition'));
    }

    public function test_download_do_anexo_legacy_funciona_com_uuid_do_item(): void
    {
        Storage::fake(config('filesystems.default'));

        $numeroDoc = 'DOC-DOWNLOAD-'.Str::upper(Str::random(8));
        $lancamentoUuid = $this->createLancamento($numeroDoc);
        $itemUuid = $this->createLancamentoItem($lancamentoUuid);
        $anexoUuid = (string) Str::uuid();
        $path = "lancamento/anexo-edicao/{$itemUuid}/comprovante.pdf";

        Storage::disk(config('filesystems.default'))->put($path, 'fake-pdf-content');

        DB::table('lancamento.lancamento_anexos')->insert([
            'uuid' => $anexoUuid,
            'parcelamento_serial' => $numeroDoc,
            'data_anexo' => now()->toDateString(),
            'usuario_anexo' => (string) Str::uuid(),
            'anexo' => 'comprovante.pdf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get("/api/lancamento/{$itemUuid}/anexos/{$anexoUuid}/download");

        $response->assertOk();
        $this->assertStringContainsString('comprovante.pdf', (string) $response->headers->get('content-disposition'));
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

    private function createLancamentoItem(string $lancamentoUuid): string
    {
        $uuid = (string) Str::uuid();
        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $tipoDocumentoUuid = (string) Str::uuid();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => (string) random_int(10000000000000, 99999999999999),
            'pf_pj' => 'PJ',
            'nome' => 'POSTO ANEXOS TESTE',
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
            'nome' => 'NOTA FISCAL',
            'sigla' => 'NF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.lancamento_item')->insert([
            'uuid' => $uuid,
            'valor' => '10.00',
            'data' => now(),
            'lancamento_beneficiario_status' => 'D',
            'lancamento_status' => 'L',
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
