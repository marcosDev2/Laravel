<?php

namespace Tests\Feature\Auth;

use App\Models\Auth\MobileDocumentRequirement;
use App\Models\Auth\MobileRegisterDocument;
use App\Models\Auth\MobileRegisterProfile;
use App\Models\Auth\MobileRegisterSubmission;
use App\Models\Auth\TermsOfUse;
use App\Models\Crm\Banco;
use App\Models\Crm\Email;
use App\Models\Crm\Fisica;
use App\Models\Crm\Juridica;
use App\Models\Crm\DadoBancario;
use App\Models\Crm\Pessoa;
use App\Models\Crm\PessoaPix;
use App\Models\Crm\Telefone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileRegisterInitTest extends TestCase
{
    use RefreshDatabase;

    private static ?string $firebaseServiceAccountJson = null;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('mobile_register.return_token_in_response', true);
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com');
        config()->set('services.meta_webhook.jwt_key', 'segredo-meta');
        config()->set('services.firebase.project_id', 'firebase-mobile-register');
        config()->set('services.firebase.service_account_json', $this->firebaseServiceAccountJson());
        config()->set('services.firebase.token_uri', 'https://oauth2.googleapis.com/token');

        Route::middleware(['api', 'auth:sanctum'])->get('/api/mobile-register-test-access', static function () {
            return response()->json(['ok' => true]);
        });
    }

    public function test_send_token_for_pf_persists_token_and_returns_delivery_payload(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);
        Mail::fake();

        $response = $this->postJson('/api/mobile-register-init/pessoa-fisica/token', [
            'cpf' => '111.444.777-35',
            'celular' => '(65) 99999-1111',
            'email' => 'pf@example.com',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.tipo_pessoa', 'PF')
            ->assertJsonPath('data.documento', '11144477735')
            ->assertJsonPath('data.enviado.whatsapp', true)
            ->assertJsonStructure(['data' => ['success', 'tipo_pessoa', 'documento', 'enviado', 'token']]);

        $this->assertIsString($response->json('data.token'));
        $this->assertSame(6, strlen((string) $response->json('data.token')));
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $response->json('data.token'));

        $this->assertDatabaseHas('auth.mobile_register_tokens', [
            'tipo_pessoa' => 'PF',
            'documento' => '11144477735',
            'email' => 'pf@example.com',
            'celular' => '65999991111',
        ]);

        Http::assertSentCount(1);
    }

    public function test_send_token_for_pj_persists_token_with_tipo_pessoa_pj(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);
        Mail::fake();

        $response = $this->postJson('/api/mobile-register-init/pessoa-juridica/token', [
            'cpf' => '04.369.329/0001-85',
            'celular' => '(65) 98888-1111',
            'email' => 'pj@example.com',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.tipo_pessoa', 'PJ')
            ->assertJsonPath('data.documento', '04369329000185');

        $this->assertDatabaseHas('auth.mobile_register_tokens', [
            'tipo_pessoa' => 'PJ',
            'documento' => '04369329000185',
            'email' => 'pj@example.com',
            'celular' => '65988881111',
        ]);
    }

    public function test_validate_token_accepts_cnpj_document(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);

        $sendResponse = $this->postJson('/api/mobile-register-init/pessoa-juridica/token', [
            'cpf' => '04.369.329/0001-85',
            'celular' => '(65) 98888-1111',
            'email' => 'pj@example.com',
        ]);

        $token = (string) $sendResponse->json('data.token');

        $response = $this->postJson('/api/mobile-register-init/validar-token', [
            'cpf' => '04369329000185',
            'token' => $token,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.valid', true);
    }

    public function test_validate_token_returns_true_for_recent_matching_token(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);

        $sendResponse = $this->postJson('/api/mobile-register-init/pessoa-fisica/token', [
            'cpf' => '111.444.777-35',
            'celular' => '(65) 99999-1111',
            'email' => 'pf@example.com',
        ]);

        $token = (string) $sendResponse->json('data.token');

        $response = $this->postJson('/api/mobile-register-init/validar-token', [
            'cpf' => '11144477735',
            'token' => $token,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.valid', true);
    }

    public function test_check_document_returns_false_when_register_does_not_exist(): void
    {
        $response = $this->postJson('/api/mobile-register-init/verificar-cadastro', [
            'documento' => '12345678901',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.documento', '12345678901')
            ->assertJsonPath('data.tem_cadastro', false)
            ->assertJsonPath('data.tipo_pessoa', null)
            ->assertJsonPath('data.status', null);
    }

    public function test_check_document_returns_true_when_register_exists_by_pessoa_document(): void
    {
        $user = $this->makeUserWithProfile(
            'P',
            'PJ',
            'Empresa Cadastrada',
            'empresa.cadastrada@example.com',
            '52998224725',
            null,
            null,
            'device-token-pj',
            '12345678000199',
        );

        $response = $this->postJson('/api/mobile-register-init/verificar-cadastro', [
            'documento' => '12.345.678/0001-99',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.documento', '12345678000199')
            ->assertJsonPath('data.tem_cadastro', true)
            ->assertJsonPath('data.tipo_pessoa', 'PJ')
            ->assertJsonPath('data.status', 'P')
            ->assertJsonPath('data.user_uuid', $user->uuid)
            ->assertJsonPath('data.profile_uuid', $user->mobileRegisterProfile->uuid);
    }

    public function test_check_email_returns_false_when_register_does_not_exist(): void
    {
        $response = $this->postJson('/api/mobile-register-init/verificar-email', [
            'email' => 'nao.existe@example.com',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.email', 'nao.existe@example.com')
            ->assertJsonPath('data.tem_cadastro', false)
            ->assertJsonPath('data.tipo_pessoa', null)
            ->assertJsonPath('data.status', null)
            ->assertJsonPath('data.user_uuid', null)
            ->assertJsonPath('data.profile_uuid', null);
    }

    public function test_check_email_returns_true_when_register_exists_by_user_email(): void
    {
        $user = $this->makeUserWithProfile(
            'P',
            'PF',
            'Usuario Email Cadastrado',
            'email.cadastrado@example.com',
            '52998224725',
        );

        $response = $this->postJson('/api/mobile-register-init/verificar-email', [
            'email' => 'EMAIL.CADASTRADO@EXAMPLE.COM',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.email', 'email.cadastrado@example.com')
            ->assertJsonPath('data.tem_cadastro', true)
            ->assertJsonPath('data.tipo_pessoa', 'PF')
            ->assertJsonPath('data.status', 'P')
            ->assertJsonPath('data.user_uuid', $user->uuid)
            ->assertJsonPath('data.profile_uuid', $user->mobileRegisterProfile->uuid);
    }

    public function test_pf_mobile_user_can_sync_and_list_own_bank_accounts(): void
    {
        $user = $this->makeUserWithProfile(
            'P',
            'PF',
            'Motorista Conta',
            'motorista.conta@example.com',
            '98765432100',
        );

        $banco = Banco::create([
            'uuid' => (string) Str::uuid(),
            'codigo' => '001',
            'nome' => 'Banco do Brasil',
            'ativo' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/mobile-register-init/me/dados-bancarios', [
                'dados_bancarios' => [
                    [
                        'banco_uuid' => $banco->uuid,
                        'agencia' => '1234',
                        'conta' => '56789-0',
                        'tipo_conta' => 'corrente',
                        'ativo' => true,
                    ],
                    [
                        'banco_uuid' => $banco->uuid,
                        'agencia' => '9999',
                        'conta' => '00001-2',
                        'tipo_conta' => 'poupanca',
                        'ativo' => true,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.agencia', '1234')
            ->assertJsonPath('data.0.conta', '56789-0')
            ->assertJsonPath('data.0.tipo_conta', 'corrente')
            ->assertJsonMissingPath('data.0.principal')
            ->assertJsonPath('data.0.banco.nome', 'BANCO DO BRASIL');

        $this->assertDatabaseHas('crm.dado_bancario', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'banco_uuid' => $banco->uuid,
            'agencia' => '1234',
            'conta' => '56789-0',
            'tipo_conta' => 'CORRENTE',
        ]);
        $this->assertDatabaseHas('crm.dado_bancario', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'agencia' => '9999',
            'conta' => '00001-2',
            'tipo_conta' => 'POUPANCA',
        ]);

        $listResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-init/me/dados-bancarios');

        $listResponse->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.tipo_conta', 'corrente');
    }

    public function test_pf_mobile_user_can_update_and_delete_own_bank_accounts(): void
    {
        $user = $this->makeUserWithProfile(
            'A',
            'PF',
            'Motorista Conta Update',
            'motorista.conta.update@example.com',
            '65498732100',
        );

        $banco = Banco::create([
            'uuid' => (string) Str::uuid(),
            'codigo' => '237',
            'nome' => 'Bradesco',
            'ativo' => true,
        ]);

        $first = DadoBancario::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $user->pessoa_uuid,
            'banco_uuid' => $banco->uuid,
            'agencia' => '1000',
            'conta' => '11111-1',
            'tipo_conta' => 'corrente',
            'principal' => true,
            'ativo' => true,
        ]);

        $second = DadoBancario::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $user->pessoa_uuid,
            'banco_uuid' => $banco->uuid,
            'agencia' => '2000',
            'conta' => '22222-2',
            'tipo_conta' => 'poupanca',
            'principal' => false,
            'ativo' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/mobile-register-init/me/dados-bancarios', [
                'dados_bancarios' => [
                    [
                        'uuid' => $first->uuid,
                        'banco_uuid' => $banco->uuid,
                        'agencia' => '3000',
                        'conta' => '33333-3',
                        'tipo_conta' => 'corrente',
                        'ativo' => true,
                    ],
                    [
                        'uuid' => $second->uuid,
                        'banco_uuid' => $banco->uuid,
                        'agencia' => '4000',
                        'conta' => '44444-4',
                        'tipo_conta' => 'poupanca',
                        'ativo' => true,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertDatabaseHas('crm.dado_bancario', [
            'uuid' => $first->uuid,
            'agencia' => '3000',
            'conta' => '33333-3',
            'tipo_conta' => 'CORRENTE',
        ]);
        $this->assertDatabaseHas('crm.dado_bancario', [
            'uuid' => $second->uuid,
            'agencia' => '4000',
            'conta' => '44444-4',
            'tipo_conta' => 'POUPANCA',
        ]);

        $deleteResponse = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/mobile-register-init/me/dados-bancarios', [
                'dados_bancarios_deleted_uuids' => [$first->uuid],
            ]);

        $deleteResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $second->uuid)
            ->assertJsonMissingPath('data.0.principal');

        $this->assertSoftDeleted('crm.dado_bancario', [
            'uuid' => $first->uuid,
        ]);
    }

    public function test_pj_mobile_user_can_manage_bank_accounts(): void
    {
        $user = $this->makeUserWithProfile(
            'A',
            'PJ',
            'Empresa Conta',
            'empresa.conta@example.com',
            '11222333000181',
            null,
            null,
            'device-token-pj',
            '11222333000181',
        );

        $banco = Banco::create([
            'uuid' => (string) Str::uuid(),
            'codigo' => '341',
            'nome' => 'Itau',
            'ativo' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/mobile-register-init/me/dados-bancarios', [
                'dados_bancarios' => [
                    [
                        'banco_uuid' => $banco->uuid,
                        'agencia' => '1234',
                        'conta' => '56789-0',
                        'tipo_conta' => 'corrente',
                        'ativo' => true,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.conta', '56789-0')
            ->assertJsonMissingPath('data.0.principal');
    }

    public function test_pending_pf_user_can_access_bank_accounts_route_when_middlewares_are_enabled(): void
    {
        $this->withMiddleware();
        $user = $this->makeUserWithProfile(
            'P',
            'PF',
            'Motorista Conta Pendente',
            'pendente.conta@example.com',
            '12345678909',
        );

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-init/me/dados-bancarios');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_pf_mobile_user_can_sync_and_list_own_pix_keys(): void
    {
        $user = $this->makeUserWithProfile(
            'P',
            'PF',
            'Motorista PIX',
            'motorista.pix@example.com',
            '11144477735',
        );

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/mobile-register-init/me/pix', [
                'pix' => [
                    [
                        'tipo_chave' => 'email',
                        'chave' => 'PIX@EXAMPLE.COM',
                        'ativo' => true,
                    ],
                    [
                        'tipo_chave' => 'telefone',
                        'chave' => '(65) 99999-1111',
                        'ativo' => true,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.tipo_chave', 'email')
            ->assertJsonPath('data.0.chave', 'pix@example.com')
            ->assertJsonMissingPath('data.0.principal')
            ->assertJsonPath('data.1.tipo_chave', 'telefone')
            ->assertJsonPath('data.1.chave', '65999991111');

        $this->assertDatabaseHas('crm.pessoa_pix', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'tipo_chave' => 'email',
            'chave' => 'pix@example.com',
        ]);
        $this->assertDatabaseHas('crm.pessoa_pix', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'tipo_chave' => 'telefone',
            'chave' => '65999991111',
        ]);

        $listResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-init/me/pix');

        $listResponse->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.chave', 'pix@example.com');
    }

    public function test_pf_mobile_user_can_update_and_delete_own_pix_keys(): void
    {
        $user = $this->makeUserWithProfile(
            'A',
            'PF',
            'Motorista PIX Update',
            'motorista.pix.update@example.com',
            '52998224725',
        );

        $firstPix = PessoaPix::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $user->pessoa_uuid,
            'tipo_chave' => 'email',
            'chave' => 'antigo@example.com',
            'principal' => true,
            'ativo' => true,
        ]);

        $secondPix = PessoaPix::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $user->pessoa_uuid,
            'tipo_chave' => 'telefone',
            'chave' => '65999990000',
            'principal' => false,
            'ativo' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/mobile-register-init/me/pix', [
                'pix' => [
                    [
                        'uuid' => $firstPix->uuid,
                        'tipo_chave' => 'cpf',
                        'chave' => '529.982.247-25',
                        'ativo' => true,
                    ],
                    [
                        'uuid' => $secondPix->uuid,
                        'tipo_chave' => 'telefone',
                        'chave' => '(65) 99999-0000',
                        'ativo' => true,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertDatabaseHas('crm.pessoa_pix', [
            'uuid' => $firstPix->uuid,
            'tipo_chave' => 'cpf',
            'chave' => '52998224725',
        ]);
        $this->assertDatabaseHas('crm.pessoa_pix', [
            'uuid' => $secondPix->uuid,
            'tipo_chave' => 'telefone',
            'chave' => '65999990000',
        ]);

        $deleteResponse = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/mobile-register-init/me/pix', [
                'pix_deleted_uuids' => [$firstPix->uuid],
            ]);

        $deleteResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $secondPix->uuid)
            ->assertJsonMissingPath('data.0.principal');

        $this->assertSoftDeleted('crm.pessoa_pix', [
            'uuid' => $firstPix->uuid,
        ]);
    }

    public function test_pj_mobile_user_can_manage_pix_keys(): void
    {
        $user = $this->makeUserWithProfile(
            'A',
            'PJ',
            'Empresa PIX',
            'empresa.pix@example.com',
            '04369329000185',
            null,
            null,
            'device-token-pj',
            '04369329000185',
        );

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/mobile-register-init/me/pix', [
                'pix' => [
                    [
                        'tipo_chave' => 'email',
                        'chave' => 'financeiro@empresa.com.br',
                        'ativo' => true,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.chave', 'financeiro@empresa.com.br')
            ->assertJsonMissingPath('data.0.principal');
    }

    public function test_pending_pf_user_can_access_pix_route_when_middlewares_are_enabled(): void
    {
        $this->withMiddleware();
        $user = $this->makeUserWithProfile(
            'P',
            'PF',
            'Motorista Pendente PIX',
            'pendente.pix@example.com',
            '12312312387',
        );

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-init/me/pix');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_register_pf_creates_user_profile_submission_and_document(): void
    {
        Storage::fake(config('filesystems.default', 'local'));

        $term = TermsOfUse::create([
            'uuid' => (string) Str::uuid(),
            'titulo' => 'Termo PF',
            'versao' => 'v1',
            'conteudo' => 'Termo vigente.',
            'ativo' => true,
            'vigente_em' => now()->subMinute(),
        ]);

        MobileDocumentRequirement::create([
            'uuid' => (string) Str::uuid(),
            'chave' => 'selfie',
            'nome' => 'Selfie',
            'tipo_pessoa' => 'PF',
            'obrigatorio' => true,
            'ativo' => true,
            'ordem' => 1,
        ]);

        $payload = [
            'cpf' => '11144477735',
            'nome_completo' => 'Usuario PF',
            'email' => 'usuario.pf@example.com',
            'celular' => '65999991111',
            'senha' => 'Senha@123',
            'aceitou_termos' => true,
        ];

        $response = $this->post('/api/mobile-register-init/pessoa-fisica/cadastro', [
            'json' => json_encode([
                ...$payload,
                'fcm_token' => 'device-token-pf',
            ], JSON_THROW_ON_ERROR),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'P');

        $user = User::query()->where('cpf', '11144477735')->first();

        $this->assertNotNull($user);
        $this->assertSame('device-token-pf', $user->fcm_token);
        $this->assertDatabaseHas('auth.mobile_register_profiles', [
            'user_uuid' => $user->uuid,
            'tipo_pessoa' => 'PF',
            'status' => 'P',
            'push_token' => 'device-token-pf',
        ]);
        $this->assertDatabaseHas('auth.mobile_register_submissions', [
            'status_avaliado' => 'P',
        ]);
        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $user->pessoa_uuid,
            'pf_pj' => 'PF',
            'cpf_cnpj' => '11144477735',
        ]);
        $this->assertDatabaseHas('crm.email', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'email' => 'usuario.pf@example.com',
        ]);
        $this->assertDatabaseHas('crm.telefone', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'telefone' => '65999991111',
        ]);
        $this->assertDatabaseHas('auth.mobile_register_documents', [
            'profile_uuid' => MobileRegisterProfile::query()->where('user_uuid', $user->uuid)->value('uuid'),
            'chave' => 'selfie',
        ]);
        $this->assertDatabaseHas('auth.terms_of_use_acceptances', [
            'user_uuid' => $user->uuid,
            'term_uuid' => $term->uuid,
            'origem' => 'cadastro',
        ]);
    }

    public function test_register_pj_creates_user_profile_submission_and_document(): void
    {
        Storage::fake(config('filesystems.default', 'local'));

        MobileDocumentRequirement::create([
            'uuid' => (string) Str::uuid(),
            'chave' => 'contrato_social',
            'nome' => 'Contrato Social',
            'tipo_pessoa' => 'PJ',
            'obrigatorio' => true,
            'ativo' => true,
            'ordem' => 1,
        ]);

        $payload = [
            'cpf' => '04.369.329/0001-85',
            'nome_completo' => 'Empresa App',
            'email' => 'empresa@app.com',
            'celular' => '65999994444',
            'senha' => 'Senha@123',
            'aceitou_termos' => true,
        ];

        $response = $this->post('/api/mobile-register-init/pessoa-juridica/cadastro', [
            'json' => json_encode([
                ...$payload,
                'fcm_token' => 'device-token-pj',
            ], JSON_THROW_ON_ERROR),
            'contrato_social' => UploadedFile::fake()->create('contrato.pdf', 200, 'application/pdf'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'P');

        $user = User::query()->where('cpf', '04369329000185')->first();

        $this->assertNotNull($user);
        $this->assertSame('device-token-pj', $user->fcm_token);
        $this->assertDatabaseHas('auth.mobile_register_profiles', [
            'user_uuid' => $user->uuid,
            'tipo_pessoa' => 'PJ',
            'status' => 'P',
            'push_token' => 'device-token-pj',
        ]);
        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $user->pessoa_uuid,
            'pf_pj' => 'PJ',
            'cpf_cnpj' => '04369329000185',
        ]);
        $this->assertDatabaseHas('crm.juridica', [
            'pessoa_uuid' => $user->pessoa_uuid,
        ]);
        $this->assertDatabaseHas('auth.mobile_register_documents', [
            'profile_uuid' => MobileRegisterProfile::query()->where('user_uuid', $user->uuid)->value('uuid'),
            'chave' => 'contrato_social',
        ]);
    }

    public function test_register_pj_reuses_existing_pessoa_by_cnpj(): void
    {
        Storage::fake(config('filesystems.default', 'local'));

        MobileDocumentRequirement::create([
            'uuid' => (string) Str::uuid(),
            'chave' => 'contrato_social',
            'nome' => 'Contrato Social',
            'tipo_pessoa' => 'PJ',
            'obrigatorio' => true,
            'ativo' => true,
            'ordem' => 1,
        ]);

        $pessoa = Pessoa::create([
            'uuid' => (string) Str::uuid(),
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => '04369329000185',
            'pf_pj' => 'PJ',
            'nome' => 'APROMS',
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'empresa' => false,
            'ativo' => true,
        ]);

        Juridica::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoa->uuid,
        ]);

        $response = $this->post('/api/mobile-register-init/pessoa-juridica/cadastro', [
            'json' => json_encode([
                'cpf' => '04.369.329/0001-85',
                'nome_completo' => 'APROMS',
                'email' => 'empresa.existente@app.com',
                'celular' => '65999994444',
                'senha' => 'Senha@123',
                'aceitou_termos' => true,
                'fcm_token' => 'device-token-pj',
            ], JSON_THROW_ON_ERROR),
            'contrato_social' => UploadedFile::fake()->create('contrato.pdf', 200, 'application/pdf'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'P');

        $user = User::query()->where('cpf', '04369329000185')->first();

        $this->assertNotNull($user);
        $this->assertSame($pessoa->uuid, $user->pessoa_uuid);
        $this->assertSame(1, Pessoa::query()->where('cpf_cnpj', '04369329000185')->count());
        $this->assertDatabaseHas('auth.mobile_register_profiles', [
            'user_uuid' => $user->uuid,
            'pessoa_uuid' => $pessoa->uuid,
            'tipo_pessoa' => 'PJ',
        ]);
    }

    public function test_whatsapp_diagnostic_returns_provider_success_payload(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'messageId' => '123'], 200),
        ]);

        $admin = $this->makeAdminUser();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/mobile-register-init/diagnostico/whatsapp', [
                'template' => 'sendRegisterTokenMotorista',
                'celular' => '65999991111',
                'token' => '123456',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.template', 'sendRegisterTokenMotorista')
            ->assertJsonPath('data.to', '5565999991111')
            ->assertJsonPath('data.provider_status', 200)
            ->assertJsonPath('data.provider_body.ok', true);
    }

    public function test_whatsapp_diagnostic_returns_provider_error_payload(): void
    {
        Http::fake([
            '*' => Http::response(['message' => 'unauthorized'], 401),
        ]);

        $admin = $this->makeAdminUser();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/mobile-register-init/diagnostico/whatsapp', [
                'template' => 'sendMessageApproveUserMotorista',
                'celular' => '65999991111',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.success', false)
            ->assertJsonPath('data.template', 'sendMessageApproveUserMotorista')
            ->assertJsonPath('data.provider_status', 401)
            ->assertJsonPath('data.provider_body.message', 'unauthorized');
    }

    public function test_show_rejected_me_returns_reason_fields_and_documents(): void
    {
        $user = $this->makeRejectedUser();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-init/cadastro-reprovado/me');

        $response->assertOk()
            ->assertJsonPath('data.status', 'R')
            ->assertJsonPath('data.motivo_reprovacao', 'DOCUMENTACAO')
            ->assertJsonPath('data.usuario.email', 'reprovado@example.com')
            ->assertJsonPath('data.campos_cadastro.nome_completo', 'Usuario Reprovado')
            ->assertJsonMissingPath('data.documentos_enviados.0.visualizar_url')
            ->assertJsonMissingPath('data.documentos_enviados.0.download_url');
    }

    public function test_list_users_returns_paginated_profiles_with_filters(): void
    {
        $admin = $this->makeAdminUser();
        $this->makeRejectedUser();
        $approved = $this->makeUserWithProfile('A', 'PF', 'Aprovado App', 'aprovado@example.com', '22233344456');

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/mobile-register-init/usuarios?status=A&tipo_pessoa=PF&nome=aprovado');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $approved->mobileRegisterProfile->uuid)
            ->assertJsonPath('data.0.status', 'A');
    }

    public function test_show_user_returns_documents_and_history(): void
    {
        $admin = $this->makeAdminUser();
        $user = $this->makeRejectedUser();
        $document = $user->mobileRegisterProfile->documents()->firstOrFail();

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $user->mobileRegisterProfile->uuid)
            ->assertJsonPath('data.status', 'R')
            ->assertJsonPath('data.usuario.email', 'reprovado@example.com')
            ->assertJsonPath('data.documentos.0.chave', 'selfie')
            ->assertJsonPath(
                'data.documentos.0.visualizar_url',
                url("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/documentos/{$document->uuid}/visualizar")
            )
            ->assertJsonPath(
                'data.documentos.0.download_url',
                url("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/documentos/{$document->uuid}/download")
            )
            ->assertJsonPath('data.historico.0.status_avaliado', 'R');
    }

    public function test_admin_can_visualize_mobile_register_document_inline(): void
    {
        Storage::fake(config('filesystems.default', 'local'));

        $admin = $this->makeAdminUser();
        $user = $this->makeRejectedUser();
        $document = $user->mobileRegisterProfile->documents()->firstOrFail();

        Storage::disk((string) config('filesystems.default'))->put((string) $document->path, 'conteudo-selfie');

        $response = $this->actingAs($admin, 'sanctum')
            ->get("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/documentos/{$document->uuid}/visualizar");

        $response->assertOk();
        $this->assertStringContainsString('inline; filename=', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('selfie-antiga.jpg', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_visualize_document_returns_401_json_when_not_authenticated(): void
    {
        $this->withMiddleware([
            \Illuminate\Auth\Middleware\Authenticate::class,
            'auth:sanctum',
        ]);

        $response = $this->get('/api/mobile-register-init/usuarios/'
            . Str::uuid()
            . '/documentos/'
            . Str::uuid()
            . '/visualizar');

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_admin_can_download_mobile_register_document_as_attachment(): void
    {
        Storage::fake(config('filesystems.default', 'local'));

        $admin = $this->makeAdminUser();
        $user = $this->makeRejectedUser();
        $document = $user->mobileRegisterProfile->documents()->firstOrFail();

        Storage::disk((string) config('filesystems.default'))->put((string) $document->path, 'conteudo-selfie');

        $response = $this->actingAs($admin, 'sanctum')
            ->get("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/documentos/{$document->uuid}/download");

        $response->assertOk();
        $this->assertStringContainsString('attachment; filename=', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('selfie-antiga.jpg', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_admin_can_upload_requirement_and_extra_documents(): void
    {
        Storage::fake(config('filesystems.default', 'local'));

        $admin = $this->makeAdminUser();
        $user = $this->makeRejectedUser();

        MobileDocumentRequirement::create([
            'uuid' => (string) Str::uuid(),
            'chave' => 'documento_identidade',
            'nome' => 'Documento de Identidade',
            'tipo_pessoa' => 'PF',
            'obrigatorio' => false,
            'ativo' => true,
            'ordem' => 2,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->post("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/documentos", [
                'documento_identidade' => UploadedFile::fake()->create('rg.pdf', 20, 'application/pdf'),
                'extras' => [
                    UploadedFile::fake()->create('laudo.pdf', 20, 'application/pdf'),
                ],
                'extras_meta' => [
                    [
                        'nome' => 'Laudo Complementar',
                        'chave' => 'laudo_complementar',
                    ],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonCount(2, 'data');

        $this->assertDatabaseHas('auth.mobile_register_documents', [
            'profile_uuid' => $user->mobileRegisterProfile->uuid,
            'chave' => 'documento_identidade',
            'nome' => 'Documento de Identidade',
            'uploaded_by_role' => 'admin',
        ]);

        $this->assertDatabaseHas('auth.mobile_register_documents', [
            'profile_uuid' => $user->mobileRegisterProfile->uuid,
            'chave' => 'laudo_complementar',
            'nome' => 'Laudo Complementar',
            'uploaded_by_role' => 'admin',
        ]);

        $detail = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}");

        $detail->assertOk()
            ->assertJsonFragment([
                'chave' => 'laudo_complementar',
                'nome' => 'Laudo Complementar',
                'eh_extra' => true,
            ]);
    }

    public function test_admin_extra_upload_requires_meta_for_each_extra_file(): void
    {
        Storage::fake(config('filesystems.default', 'local'));

        $admin = $this->makeAdminUser();
        $user = $this->makeRejectedUser();

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/documentos", [
                'extras' => [
                    UploadedFile::fake()->create('solto.pdf', 20, 'application/pdf'),
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['extras_meta']);
    }

    public function test_review_user_approves_pending_profile(): void
    {
        $this->fakeReviewNotifications();

        $admin = $this->makeAdminUser();
        $user = $this->makePendingUser();

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/analise", [
                'status' => 'A',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'A')
            ->assertJsonPath('data.notificacoes.whatsapp', true)
            ->assertJsonPath('data.notificacoes.push', true);

        $this->assertDatabaseHas('auth.mobile_register_profiles', [
            'uuid' => $user->mobileRegisterProfile->uuid,
            'status' => 'A',
        ]);
        $this->assertDatabaseHas('auth.mobile_register_submissions', [
            'profile_uuid' => $user->mobileRegisterProfile->uuid,
            'status_avaliado' => 'A',
            'actor_user_uuid' => $admin->uuid,
        ]);
        $this->assertDatabaseHas('auth.firebase_notifications', [
            'user_uuid' => $user->uuid,
            'titulo' => 'Usuario Aprovado',
        ]);
    }

    public function test_review_user_approval_copies_active_defaults_for_motorista(): void
    {
        $this->fakeReviewNotifications();

        $admin = $this->makeAdminUser();
        $user = $this->makePendingUser('PF', 'Motorista Parametro', 'motorista.param@example.com', '33344455560');
        $produtoUuid = $this->createProdutoServicoForParametro('PRODUTO MOTORISTA PARAM');

        DB::table('faturamento.parametro_app_consumo_default')->insert([
            'uuid' => (string) Str::uuid(),
            'tipo_parceiro' => 'motorista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '0.80',
            'max_consumos_total' => 10,
            'tipo_pagamento_default' => 'pix',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('faturamento.parametro_app_consumo_limite_diario_default')->insert([
            'uuid' => (string) Str::uuid(),
            'tipo_parceiro' => 'motorista',
            'max_consumos_dia' => 2,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/analise", [
                'status' => 'A',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'A');

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_pessoa', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'tipo_parceiro' => 'motorista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '0.80',
            'max_consumos_total' => 10,
            'tipo_pagamento_default' => 'pix',
            'origem' => 'default',
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_limite_diario_pessoa', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'tipo_parceiro' => 'motorista',
            'max_consumos_dia' => 2,
            'origem' => 'default',
            'ativo' => true,
        ]);
    }

    public function test_review_user_approval_copies_active_defaults_for_frotista(): void
    {
        $this->fakeReviewNotifications();

        $admin = $this->makeAdminUser();
        $user = $this->makePendingUser('PJ', 'Frotista Parametro', 'frotista.param@example.com', '04369329000185');
        $produtoUuid = $this->createProdutoServicoForParametro('PRODUTO FROTISTA PARAM');

        DB::table('faturamento.parametro_app_consumo_default')->insert([
            'uuid' => (string) Str::uuid(),
            'tipo_parceiro' => 'frotista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '1.20',
            'max_consumos_total' => 8,
            'tipo_pagamento_default' => 'deposito_conta',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('faturamento.parametro_app_consumo_limite_diario_default')->insert([
            'uuid' => (string) Str::uuid(),
            'tipo_parceiro' => 'frotista',
            'max_consumos_dia' => 1,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/analise", [
                'status' => 'A',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'A');

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_pessoa', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'tipo_parceiro' => 'frotista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '1.20',
            'max_consumos_total' => 8,
            'tipo_pagamento_default' => 'deposito_conta',
            'origem' => 'default',
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_limite_diario_pessoa', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'tipo_parceiro' => 'frotista',
            'max_consumos_dia' => 1,
            'origem' => 'default',
            'ativo' => true,
        ]);
    }

    public function test_review_user_approval_does_not_overwrite_existing_parametro_app_consumo_pessoa(): void
    {
        $this->fakeReviewNotifications();

        $admin = $this->makeAdminUser();
        $user = $this->makePendingUser('PF', 'Motorista Override', 'motorista.override@example.com', '33344455561');
        $produtoUuid = $this->createProdutoServicoForParametro('PRODUTO OVERRIDE PARAM');
        $defaultUuid = (string) Str::uuid();

        DB::table('faturamento.parametro_app_consumo_default')->insert([
            'uuid' => $defaultUuid,
            'tipo_parceiro' => 'motorista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '0.80',
            'max_consumos_total' => 10,
            'tipo_pagamento_default' => 'pix',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('faturamento.parametro_app_consumo_limite_diario_default')->insert([
            'uuid' => (string) Str::uuid(),
            'tipo_parceiro' => 'motorista',
            'max_consumos_dia' => 2,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('faturamento.parametro_app_consumo_pessoa')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $user->pessoa_uuid,
            'tipo_parceiro' => 'motorista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '1.50',
            'max_consumos_total' => 5,
            'tipo_pagamento_default' => 'deposito_conta',
            'origem' => 'manual',
            'parametro_app_consumo_default_uuid' => null,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('faturamento.parametro_app_consumo_limite_diario_pessoa')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $user->pessoa_uuid,
            'tipo_parceiro' => 'motorista',
            'max_consumos_dia' => 1,
            'origem' => 'manual',
            'parametro_app_consumo_limite_diario_default_uuid' => null,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/analise", [
                'status' => 'A',
            ])
            ->assertOk();

        $this->assertSame(1, DB::table('faturamento.parametro_app_consumo_pessoa')
            ->where('pessoa_uuid', $user->pessoa_uuid)
            ->where('produto_servicos_uuid', $produtoUuid)
            ->where('ativo', true)
            ->count());

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_pessoa', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => '1.50',
            'max_consumos_total' => 5,
            'tipo_pagamento_default' => 'deposito_conta',
            'origem' => 'manual',
        ]);

        $this->assertDatabaseHas('faturamento.parametro_app_consumo_limite_diario_pessoa', [
            'pessoa_uuid' => $user->pessoa_uuid,
            'tipo_parceiro' => 'motorista',
            'max_consumos_dia' => 1,
            'origem' => 'manual',
            'ativo' => true,
        ]);
    }

    public function test_review_user_approval_uses_fallback_phone_and_profile_push_token(): void
    {
        $this->fakeReviewNotifications();

        $admin = $this->makeAdminUser();
        $user = $this->makePendingUser('PJ', 'Usuario Pendente PJ', 'pendente-pj@example.com', '04369329000185');

        $user->update([
            'fcm_token' => null,
        ]);

        $user->mobileRegisterProfile()->update([
            'push_token' => 'device-token-profile-only',
            'push_token_updated_at' => now(),
        ]);

        $user->mobileRegisterProfile->pessoa->telefones()->update([
            'principal' => false,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/analise", [
                'status' => 'A',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'A')
            ->assertJsonPath('data.notificacoes.whatsapp', true)
            ->assertJsonPath('data.notificacoes.push', true);

        $this->assertDatabaseHas('auth.firebase_notifications', [
            'user_uuid' => $user->uuid,
            'titulo' => 'Usuario Aprovado',
        ]);
    }

    public function test_review_user_approves_rejected_profile(): void
    {
        $this->fakeReviewNotifications();

        $admin = $this->makeAdminUser();
        $user = $this->makeRejectedUser();

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/analise", [
                'status' => 'A',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'A')
            ->assertJsonPath('data.motivo_reprovacao', null)
            ->assertJsonPath('data.notificacoes.whatsapp', true)
            ->assertJsonPath('data.notificacoes.push', true);

        $this->assertDatabaseHas('auth.mobile_register_profiles', [
            'uuid' => $user->mobileRegisterProfile->uuid,
            'status' => 'A',
            'motivo_reprovacao' => null,
        ]);
        $this->assertDatabaseHas('auth.mobile_register_submissions', [
            'profile_uuid' => $user->mobileRegisterProfile->uuid,
            'status_avaliado' => 'A',
            'actor_user_uuid' => $admin->uuid,
        ]);
        $this->assertDatabaseHas('auth.firebase_notifications', [
            'user_uuid' => $user->uuid,
            'titulo' => 'Usuario Aprovado',
        ]);
    }

    public function test_review_user_reproves_pending_profile_with_reason(): void
    {
        $this->fakeReviewNotifications();

        $admin = $this->makeAdminUser();
        $user = $this->makePendingUser('PF', 'Usuario Reprovado Admin', 'reprovar@example.com', '33344455567');

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/analise", [
                'status' => 'R',
                'observacao' => 'REENVIAR DOCUMENTO',
                'motivo_reprovacao' => 'DOCUMENTO ILEGIVEL',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'R')
            ->assertJsonPath('data.motivo_reprovacao', 'DOCUMENTO ILEGIVEL')
            ->assertJsonPath('data.notificacoes.push', true);

        $this->assertDatabaseHas('auth.mobile_register_profiles', [
            'uuid' => $user->mobileRegisterProfile->uuid,
            'status' => 'R',
            'motivo_reprovacao' => 'DOCUMENTO ILEGIVEL',
        ]);
        $this->assertDatabaseHas('auth.mobile_register_submissions', [
            'profile_uuid' => $user->mobileRegisterProfile->uuid,
            'status_avaliado' => 'R',
            'motivo_reprovacao' => 'DOCUMENTO ILEGIVEL',
        ]);
        $this->assertDatabaseHas('auth.firebase_notifications', [
            'user_uuid' => $user->uuid,
            'titulo' => 'Usuario Reprovado',
        ]);
    }

    public function test_review_user_reproves_approved_profile_with_reason(): void
    {
        $this->fakeReviewNotifications();

        $admin = $this->makeAdminUser();
        $user = $this->makeUserWithProfile('A', 'PF', 'Usuario Aprovado Reprovado', 'aprovado-reprovado@example.com', '33344455568');

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/analise", [
                'status' => 'R',
                'observacao' => 'DOCUMENTACAO INVALIDADA NA REVISAO',
                'motivo_reprovacao' => 'DIVERGENCIA CADASTRAL',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'R')
            ->assertJsonPath('data.motivo_reprovacao', 'DIVERGENCIA CADASTRAL')
            ->assertJsonPath('data.notificacoes.push', true);

        $this->assertDatabaseHas('auth.mobile_register_profiles', [
            'uuid' => $user->mobileRegisterProfile->uuid,
            'status' => 'R',
            'motivo_reprovacao' => 'DIVERGENCIA CADASTRAL',
        ]);
        $this->assertDatabaseHas('auth.mobile_register_submissions', [
            'profile_uuid' => $user->mobileRegisterProfile->uuid,
            'status_avaliado' => 'R',
            'motivo_reprovacao' => 'DIVERGENCIA CADASTRAL',
            'actor_user_uuid' => $admin->uuid,
        ]);
        $this->assertDatabaseHas('auth.firebase_notifications', [
            'user_uuid' => $user->uuid,
            'titulo' => 'Usuario Reprovado',
        ]);
    }

    public function test_review_user_returns_push_error_details_when_firebase_fails(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
            'https://fcm.googleapis.com/*' => Http::response([
                'error' => [
                    'code' => 404,
                    'message' => 'Requested entity was not found.',
                    'status' => 'NOT_FOUND',
                    'details' => [
                        [
                            '@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError',
                            'errorCode' => 'UNREGISTERED',
                        ],
                    ],
                ],
            ], 404),
            '*' => Http::response(['ok' => true], 200),
        ]);
        Mail::fake();

        $admin = $this->makeAdminUser();
        $user = $this->makePendingUser();

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/analise", [
                'status' => 'A',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'A')
            ->assertJsonPath('data.notificacoes.whatsapp', true)
            ->assertJsonPath('data.notificacoes.push', false)
            ->assertJsonPath('data.notificacoes.inbox', true)
            ->assertJsonPath('data.notificacoes.push_status', 500)
            ->assertJsonPath('data.notificacoes.push_error.reason', 'provider_error')
            ->assertJsonPath('data.notificacoes.push_error.provider_status', 404);

        $this->assertDatabaseHas('auth.usuario', [
            'uuid' => $user->uuid,
            'fcm_token' => null,
        ]);
        $this->assertDatabaseHas('auth.mobile_register_profiles', [
            'uuid' => $user->mobileRegisterProfile->uuid,
            'push_token' => null,
        ]);
    }

    public function test_review_user_inactivates_approved_profile(): void
    {
        $admin = $this->makeAdminUser();
        $user = $this->makeUserWithProfile('A', 'PF', 'Usuario Inativado', 'inativado@example.com', '44455566689');

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/analise", [
                'status' => 'I',
                'observacao' => 'INATIVADO PELA APROMS',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'I');

        $this->assertDatabaseHas('auth.mobile_register_profiles', [
            'uuid' => $user->mobileRegisterProfile->uuid,
            'status' => 'I',
        ]);
        $this->assertDatabaseHas('auth.mobile_register_submissions', [
            'profile_uuid' => $user->mobileRegisterProfile->uuid,
            'status_avaliado' => 'I',
        ]);
    }

    public function test_review_user_approves_inactive_profile(): void
    {
        $this->fakeReviewNotifications();

        $admin = $this->makeAdminUser();
        $user = $this->makeUserWithProfile('I', 'PF', 'Usuario Reativado', 'reativado@example.com', '44455566690');

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/mobile-register-init/usuarios/{$user->mobileRegisterProfile->uuid}/analise", [
                'status' => 'A',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'A')
            ->assertJsonPath('data.notificacoes.whatsapp', true)
            ->assertJsonPath('data.notificacoes.push', true);

        $this->assertDatabaseHas('auth.mobile_register_profiles', [
            'uuid' => $user->mobileRegisterProfile->uuid,
            'status' => 'A',
        ]);
        $this->assertDatabaseHas('auth.mobile_register_submissions', [
            'profile_uuid' => $user->mobileRegisterProfile->uuid,
            'status_avaliado' => 'A',
            'actor_user_uuid' => $admin->uuid,
        ]);
        $this->assertDatabaseHas('auth.firebase_notifications', [
            'user_uuid' => $user->uuid,
            'titulo' => 'Usuario Aprovado',
        ]);
    }

    public function test_resubmit_rejected_documents_changes_status_back_to_pending(): void
    {
        Storage::fake(config('filesystems.default', 'local'));
        $user = $this->makeRejectedUser();

        $response = $this->actingAs($user, 'sanctum')
            ->post('/api/mobile-register-init/cadastro-reprovado/documentos', [
                'json' => json_encode([
                    'nome_completo' => 'Usuario Ajustado',
                    'email' => 'ajustado@example.com',
                    'celular' => '65998887777',
                    'fcm_token' => 'device-token-reenvio',
                ], JSON_THROW_ON_ERROR),
                'selfie' => UploadedFile::fake()->image('nova-selfie.jpg'),
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'P');

        $this->assertDatabaseHas('auth.mobile_register_profiles', [
            'user_uuid' => $user->uuid,
            'status' => 'P',
            'motivo_reprovacao' => null,
            'push_token' => 'device-token-reenvio',
        ]);
        $this->assertDatabaseHas('auth.usuario', [
            'uuid' => $user->uuid,
            'fcm_token' => 'device-token-reenvio',
        ]);
        $this->assertDatabaseHas('auth.mobile_register_submissions', [
            'profile_uuid' => $user->mobileRegisterProfile->uuid,
            'status_avaliado' => 'P',
            'actor_user_uuid' => $user->uuid,
        ]);
    }

    public function test_rejected_user_is_blocked_from_non_whitelisted_route_when_middlewares_are_enabled(): void
    {
        $this->withMiddleware();
        $user = $this->makeRejectedUser();

        $blocked = $this->actingAs($user, 'sanctum')
            ->getJson('/api/usuarios');

        $blocked->assertForbidden()
            ->assertJsonPath('cadastro_app.status', 'R');

        $allowed = $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-init/cadastro-reprovado/me');

        $allowed->assertOk()
            ->assertJsonPath('data.status', 'R');
    }

    public function test_approved_user_can_access_non_whitelisted_route_when_middlewares_are_enabled(): void
    {
        $this->withMiddleware();
        $user = $this->makeUserWithProfile('A', 'PF', 'Usuario Aprovado Livre', 'livre@example.com', '55566677780');

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-test-access');

        $response->assertOk()
            ->assertJsonPath('ok', true);
    }

    private function makeRejectedUser(): User
    {
        return $this->makeUserWithProfile(
            'R',
            'PF',
            'Usuario Reprovado',
            'reprovado@example.com',
            '11144477735',
            'DOCUMENTACAO',
            'REENVIAR SELFIE'
        );
    }

    private function makePendingUser(
        string $tipoPessoa = 'PF',
        string $nome = 'Usuario Pendente',
        string $email = 'pendente@example.com',
        string $cpf = '12312312387',
    ): User {
        return $this->makeUserWithProfile('P', $tipoPessoa, $nome, $email, $cpf);
    }

    private function makeAdminUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => 'admin.mobile@example.com',
            'nome' => 'Admin Mobile',
            'cpf' => '98765432100',
            'senha' => 'Senha@123',
            'ativo' => true,
        ]);
    }

    private function makeUserWithProfile(
        string $status,
        string $tipoPessoa,
        string $nome,
        string $email,
        string $cpf,
        ?string $motivoReprovacao = null,
        ?string $observacaoAnalise = null,
        string $pushToken = 'device-token-default',
        ?string $pessoaDocumento = null,
    ): User {
        $requirement = MobileDocumentRequirement::query()->firstOrCreate(
            ['chave' => 'selfie'],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'Selfie',
                'tipo_pessoa' => 'AMBOS',
                'obrigatorio' => true,
                'ativo' => true,
                'ordem' => 1,
            ]
        );

        $pessoa = Pessoa::create([
            'uuid' => (string) Str::uuid(),
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => $pessoaDocumento ?? $cpf,
            'pf_pj' => $tipoPessoa,
            'nome' => $nome,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'empresa' => false,
            'ativo' => true,
        ]);

        if ($tipoPessoa === 'PF') {
            Fisica::create([
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $pessoa->uuid,
            ]);
        }

        if ($tipoPessoa === 'PJ') {
            Juridica::create([
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $pessoa->uuid,
            ]);
        }

        Telefone::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoa->uuid,
            'tipo' => 'CELULAR',
            'telefone' => '65999991111',
            'principal' => true,
            'ativo' => true,
        ]);

        Email::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoa->uuid,
            'tipo' => 'PESSOAL',
            'email' => $email,
            'principal' => true,
            'ativo' => true,
        ]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoa->uuid,
            'email' => $email,
            'nome' => $nome,
            'cpf' => $cpf,
            'senha' => 'Senha@123',
            'fcm_token' => $pushToken,
            'ativo' => true,
        ]);

        $profile = MobileRegisterProfile::create([
            'uuid' => (string) Str::uuid(),
            'user_uuid' => $user->uuid,
            'pessoa_uuid' => $pessoa->uuid,
            'tipo_pessoa' => $tipoPessoa,
            'status' => $status,
            'motivo_reprovacao' => $motivoReprovacao,
            'observacao_analise' => $observacaoAnalise,
            'push_token' => $pushToken,
            'push_token_updated_at' => now(),
        ]);

        MobileRegisterDocument::create([
            'uuid' => (string) Str::uuid(),
            'profile_uuid' => $profile->uuid,
            'requirement_uuid' => $requirement->uuid,
            'chave' => 'selfie',
            'nome' => 'Selfie',
            'original_name' => 'selfie-antiga.jpg',
            'stored_name' => 'selfie-antiga.jpg',
            'disk' => config('filesystems.default', 'local'),
            'path' => sprintf('mobile-register-init/%s/%s/selfie/selfie-antiga.jpg', strtolower($tipoPessoa), $cpf),
            'mime' => 'image/jpeg',
            'size' => 1000,
            'uploaded_by_uuid' => $user->uuid,
            'uploaded_by_role' => 'user',
        ]);

        MobileRegisterSubmission::create([
            'uuid' => (string) Str::uuid(),
            'profile_uuid' => $profile->uuid,
            'status_avaliado' => $status,
            'motivo_reprovacao' => $motivoReprovacao,
            'observacao' => $observacaoAnalise,
            'actor_user_uuid' => $user->uuid,
        ]);

        return $user->fresh();
    }

    private function firebaseServiceAccountJson(): string
    {
        if (self::$firebaseServiceAccountJson !== null) {
            return self::$firebaseServiceAccountJson;
        }

        $privateKey = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        if ($privateKey === false) {
            throw new \RuntimeException('Falha ao gerar chave privada para teste do Firebase.');
        }

        openssl_pkey_export($privateKey, $exportedKey);

        self::$firebaseServiceAccountJson = json_encode([
            'type' => 'service_account',
            'project_id' => 'firebase-mobile-register',
            'private_key_id' => 'test-key-id',
            'private_key' => $exportedKey,
            'client_email' => 'firebase-mobile-register@test-project.iam.gserviceaccount.com',
            'client_id' => '123456789',
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ], JSON_THROW_ON_ERROR);

        return self::$firebaseServiceAccountJson;
    }

    private function fakeReviewNotifications(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
            'https://fcm.googleapis.com/*' => Http::response([
                'name' => 'projects/firebase-mobile-register/messages/123',
            ], 200),
            '*' => Http::response(['ok' => true], 200),
        ]);

        Mail::fake();
    }

    private function createProdutoServicoForParametro(string $nome): string
    {
        $uuid = (string) Str::uuid();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'codigo' => Str::upper(Str::slug($nome, '_')),
            'ativo' => true,
            'categoria_produto_servicos_uuid' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        return $uuid;
    }
}
