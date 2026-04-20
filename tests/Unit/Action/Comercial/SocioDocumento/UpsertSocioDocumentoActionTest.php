<?php

namespace Tests\Unit\Action\Comercial\SocioDocumento;

use App\Actions\Comercial\SocioDocumento\UpsertSocioDocumentoAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpsertSocioDocumentoActionTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    private UpsertSocioDocumentoAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake((string) config('filesystems.default'));
        $this->action = app(UpsertSocioDocumentoAction::class);
    }

    public function test_execute_replaces_documento_and_removes_old_file(): void
    {
        $user = $this->createAuthenticatedUser();
        $socioUuid = $this->createSocio();

        $this->actingAs($user, 'sanctum');

        $this->action->execute($socioUuid, [
            'documentos' => [
                'documento_identificacao' => UploadedFile::fake()->create('rg-antigo.pdf', 20, 'application/pdf'),
            ],
        ]);

        $documentoAntigo = DB::table('comercial.socio_documento')
            ->where('socio_pessoa_uuid', $socioUuid)
            ->where('tipo', 'documento_identificacao')
            ->first();

        $this->assertNotNull($documentoAntigo);

        $result = $this->action->execute($socioUuid, [
            'documentos' => [
                'documento_identificacao' => UploadedFile::fake()->create('rg-novo.pdf', 20, 'application/pdf'),
            ],
        ]);

        $this->assertSame($socioUuid, $result['data']['socio_uuid']);
        $this->assertSame('rg-novo.pdf', $result['data']['documentos'][0]['arquivo']['nome_original']);

        $this->assertSoftDeleted('comercial.socio_documento', [
            'uuid' => $documentoAntigo->uuid,
        ]);

        Storage::disk((string) config('filesystems.default'))->assertMissing((string) $documentoAntigo->pasta);
    }

    private function createSocio(): string
    {
        self::$sequence++;

        $pessoaUuid = (string) Str::uuid();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => str_pad((string) (60000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'pf_pj' => 'PF',
            'nome' => 'SOCIO ACTION ' . self::$sequence,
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
            'email' => sprintf('socio-documento-action.%d@example.com', self::$sequence),
            'nome' => 'USUARIO SOCIO DOCUMENTO ACTION ' . self::$sequence,
            'cpf' => str_pad((string) (16000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }
}
