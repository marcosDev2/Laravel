<?php

namespace Tests\Feature\Comercial;

use App\Models\User;
use App\Support\Comercial\SocioDocumentoTipoCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SocioDocumentoCrudTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_upsert_uploads_partial_documento_for_socio(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $socioUuid = $this->createSocio();

        $response = $this->actingAs($user, 'sanctum')
            ->put("/api/comercial/socios/{$socioUuid}/documentos", [
                'documentos' => [
                    'documento_identificacao' => UploadedFile::fake()->create('rg.pdf', 20, 'application/pdf'),
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.socio_uuid', $socioUuid)
            ->assertJsonPath('data.pessoa.uuid', $socioUuid)
            ->assertJsonCount(6, 'data.documentos')
            ->assertJsonPath('data.documentos.0.tipo', 'documento_identificacao')
            ->assertJsonPath('data.documentos.0.arquivo.nome_original', 'rg.pdf');

        $path = DB::table('comercial.socio_documento')
            ->where('socio_pessoa_uuid', $socioUuid)
            ->where('tipo', 'documento_identificacao')
            ->value('pasta');

        $this->assertNotNull($path);
        Storage::disk((string) config('filesystems.default'))->assertExists((string) $path);
    }

    public function test_upsert_uploads_multiple_tipos_for_socio(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $socioUuid = $this->createSocio();

        $response = $this->actingAs($user, 'sanctum')
            ->put("/api/comercial/socios/{$socioUuid}/documentos", [
                'documentos' => [
                    'documento_identificacao' => UploadedFile::fake()->create('rg.pdf', 20, 'application/pdf'),
                    'imposto_renda' => UploadedFile::fake()->create('irpf.pdf', 20, 'application/pdf'),
                ],
            ]);

        $response->assertOk()
            ->assertJsonCount(6, 'data.documentos');

        $this->assertDatabaseHas('comercial.socio_documento', [
            'socio_pessoa_uuid' => $socioUuid,
            'tipo' => 'documento_identificacao',
            'nome_original' => 'rg.pdf',
        ]);

        $this->assertDatabaseHas('comercial.socio_documento', [
            'socio_pessoa_uuid' => $socioUuid,
            'tipo' => 'imposto_renda',
            'nome_original' => 'irpf.pdf',
        ]);
    }

    public function test_upsert_replaces_existing_documento_of_same_type(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $socioUuid = $this->createSocio();

        $this->actingAs($user, 'sanctum')
            ->put("/api/comercial/socios/{$socioUuid}/documentos", [
                'documentos' => [
                    'documento_identificacao' => UploadedFile::fake()->create('rg-antigo.pdf', 20, 'application/pdf'),
                ],
            ])
            ->assertOk();

        $documentoAntigo = DB::table('comercial.socio_documento')
            ->where('socio_pessoa_uuid', $socioUuid)
            ->where('tipo', 'documento_identificacao')
            ->first();

        $this->assertNotNull($documentoAntigo);

        $response = $this->actingAs($user, 'sanctum')
            ->put("/api/comercial/socios/{$socioUuid}/documentos", [
                'documentos' => [
                    'documento_identificacao' => UploadedFile::fake()->create('rg-novo.pdf', 20, 'application/pdf'),
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.documentos.0.arquivo.nome_original', 'rg-novo.pdf');

        $this->assertDatabaseHas('comercial.socio_documento', [
            'socio_pessoa_uuid' => $socioUuid,
            'tipo' => 'documento_identificacao',
            'nome_original' => 'rg-novo.pdf',
        ]);

        $this->assertSoftDeleted('comercial.socio_documento', [
            'uuid' => $documentoAntigo->uuid,
        ]);

        Storage::disk((string) config('filesystems.default'))->assertMissing((string) $documentoAntigo->pasta);

        $this->assertSame(
            1,
            DB::table('comercial.socio_documento')
                ->where('socio_pessoa_uuid', $socioUuid)
                ->where('tipo', 'documento_identificacao')
                ->whereNull('deleted_at')
                ->count()
        );
    }

    public function test_upsert_returns_422_for_invalid_tipo_key(): void
    {
        $user = $this->createAuthenticatedUser();
        $socioUuid = $this->createSocio();

        $response = $this->actingAs($user, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->put("/api/comercial/socios/{$socioUuid}/documentos", [
                'documentos' => [
                    'tipo-invalido' => UploadedFile::fake()->create('arquivo.pdf', 20, 'application/pdf'),
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['documentos.tipo-invalido']);
    }

    public function test_upsert_returns_422_for_nonexistent_socio(): void
    {
        $user = $this->createAuthenticatedUser();

        $response = $this->actingAs($user, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->put('/api/comercial/socios/' . Str::uuid() . '/documentos', [
                'documentos' => [
                    'documento_identificacao' => UploadedFile::fake()->create('rg.pdf', 20, 'application/pdf'),
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['socio_uuid']);
    }

    public function test_index_returns_all_fixed_document_types_for_socio(): void
    {
        $user = $this->createAuthenticatedUser();
        $socioUuid = $this->createSocio();

        DB::table('comercial.socio_documento')->insert([
            'uuid' => (string) Str::uuid(),
            'socio_pessoa_uuid' => $socioUuid,
            'tipo' => 'declaracao',
            'usuario_uuid' => $user->uuid,
            'pasta' => 'comercial/socio-documento/teste/declaracao.pdf',
            'nome_original' => 'declaracao.pdf',
            'disk' => (string) config('filesystems.default'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/socios/{$socioUuid}/documentos");

        $response->assertOk()
            ->assertJsonPath('data.socio_uuid', $socioUuid)
            ->assertJsonPath('data.pessoa.uuid', $socioUuid)
            ->assertJsonCount(count(SocioDocumentoTipoCatalog::all()), 'data.documentos')
            ->assertJsonPath('data.documentos.4.tipo', 'declaracao')
            ->assertJsonPath('data.documentos.4.arquivo.nome_original', 'declaracao.pdf')
            ->assertJsonPath('data.documentos.0.arquivo', null);
    }

    public function test_index_returns_visualizar_and_download_urls_for_uploaded_documento(): void
    {
        $user = $this->createAuthenticatedUser();
        $socioUuid = $this->createSocio();
        $documentoUuid = (string) Str::uuid();

        DB::table('comercial.socio_documento')->insert([
            'uuid' => $documentoUuid,
            'socio_pessoa_uuid' => $socioUuid,
            'tipo' => 'declaracao',
            'usuario_uuid' => $user->uuid,
            'pasta' => 'comercial/socio-documento/teste/declaracao.pdf',
            'nome_original' => 'declaracao.pdf',
            'disk' => (string) config('filesystems.default'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/socios/{$socioUuid}/documentos");

        $response->assertOk()
            ->assertJsonPath(
                'data.documentos.4.arquivo.visualizar_url',
                url("/api/comercial/socios/{$socioUuid}/documentos/{$documentoUuid}/visualizar")
            )
            ->assertJsonPath(
                'data.documentos.4.arquivo.download_url',
                url("/api/comercial/socios/{$socioUuid}/documentos/{$documentoUuid}/download")
            );
    }

    public function test_visualizar_streams_socio_documento_inline(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $socioUuid = $this->createSocio();
        $documentoUuid = (string) Str::uuid();
        $path = 'comercial/socio-documento/' . $socioUuid . '/rg.pdf';

        Storage::disk((string) config('filesystems.default'))->put($path, 'conteudo-rg');

        DB::table('comercial.socio_documento')->insert([
            'uuid' => $documentoUuid,
            'socio_pessoa_uuid' => $socioUuid,
            'tipo' => 'documento_identificacao',
            'usuario_uuid' => $user->uuid,
            'pasta' => $path,
            'nome_original' => 'rg.pdf',
            'disk' => (string) config('filesystems.default'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/socios/{$socioUuid}/documentos/{$documentoUuid}/visualizar");

        $response->assertOk();
        $this->assertStringContainsString('inline; filename=', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('rg.pdf', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_download_streams_socio_documento_as_attachment(): void
    {
        Storage::fake((string) config('filesystems.default'));

        $user = $this->createAuthenticatedUser();
        $socioUuid = $this->createSocio();
        $documentoUuid = (string) Str::uuid();
        $path = 'comercial/socio-documento/' . $socioUuid . '/irpf.pdf';

        Storage::disk((string) config('filesystems.default'))->put($path, 'conteudo-irpf');

        DB::table('comercial.socio_documento')->insert([
            'uuid' => $documentoUuid,
            'socio_pessoa_uuid' => $socioUuid,
            'tipo' => 'imposto_renda',
            'usuario_uuid' => $user->uuid,
            'pasta' => $path,
            'nome_original' => 'irpf.pdf',
            'disk' => (string) config('filesystems.default'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->get("/api/comercial/socios/{$socioUuid}/documentos/{$documentoUuid}/download");

        $response->assertOk();
        $this->assertStringContainsString('attachment; filename=', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('irpf.pdf', (string) $response->headers->get('Content-Disposition'));
    }

    private function createSocio(): string
    {
        self::$sequence++;

        $pessoaUuid = (string) Str::uuid();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => str_pad((string) (50000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'pf_pj' => 'PF',
            'nome' => 'SOCIO DOCUMENTO ' . self::$sequence,
            'socio' => true,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('crm.socio')->insert([
            'pessoa_uuid' => $pessoaUuid,
            'uuid' => (string) Str::uuid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $pessoaUuid;
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('socio-documento.%d@example.com', self::$sequence),
            'nome' => 'USUARIO SOCIO DOCUMENTO ' . self::$sequence,
            'cpf' => str_pad((string) (15000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }
}
