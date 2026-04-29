<?php

namespace Tests\Feature\Shared;

use App\Models\Shared\MobileUploadSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileUploadSessionTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/shared/mobile-upload-sessions';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withMiddleware();
        config(['mobile_upload.frontend_url' => 'https://front.aproms.com.br']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_authenticated_user_creates_mobile_upload_session(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-28 15:15:00', 'UTC'));

        $user = $this->createUser();
        $payload = $this->validPayload();
        $expectedExpiresAt = now()->addMinutes($payload['expiresInMinutes']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson(self::ENDPOINT, $payload);

        $response->assertCreated()
            ->assertJsonPath('status', MobileUploadSession::STATUS_PENDING)
            ->assertJsonPath('accept', $payload['accept'])
            ->assertJsonPath('multiple', true)
            ->assertJsonPath('maxFileSizeMb', 10)
            ->assertJsonPath('expiresAt', '2026-04-28T15:30:00.000Z')
            ->assertJsonMissingPath('context');

        $this->assertSame([
            'sessionId',
            'uploadUrl',
            'status',
            'accept',
            'multiple',
            'maxFileSizeMb',
            'expiresAt',
        ], array_keys($response->json()));

        $sessionId = $response->json('sessionId');
        $this->assertIsString($sessionId);
        $this->assertSame(32, strlen($sessionId));

        $session = MobileUploadSession::query()
            ->where('session_id', $sessionId)
            ->firstOrFail();

        $this->assertNotSame($session->id, $sessionId);
        $this->assertSame($user->uuid, $session->user_uuid);
        $this->assertSame(MobileUploadSession::STATUS_PENDING, $session->status);
        $this->assertEquals($payload['context'], $session->context);
        $this->assertSame(
            $expectedExpiresAt->format('Y-m-d H:i:s'),
            $session->expires_at->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            'https://front.aproms.com.br/mobile-upload/'.$sessionId,
            $response->json('uploadUrl')
        );
    }

    public function test_unauthenticated_user_receives_401(): void
    {
        $response = $this->postJson(self::ENDPOINT, $this->validPayload());

        $response->assertUnauthorized();
    }

    public function test_invalid_payload_receives_422(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson(self::ENDPOINT, [
                'accept' => '',
                'multiple' => 'not-a-boolean',
                'maxFileSizeMb' => 0,
                'expiresInMinutes' => 61,
                'context' => [],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'accept',
                'multiple',
                'maxFileSizeMb',
                'expiresInMinutes',
                'context.origin',
            ]);
    }

    public function test_upload_url_uses_configured_frontend_url_without_duplicate_slash(): void
    {
        config(['mobile_upload.frontend_url' => 'https://front.aproms.com.br/']);

        $response = $this->actingAs($this->createUser(), 'sanctum')
            ->postJson(self::ENDPOINT, $this->validPayload());

        $response->assertCreated();

        $sessionId = $response->json('sessionId');

        $this->assertSame(
            'https://front.aproms.com.br/mobile-upload/'.$sessionId,
            $response->json('uploadUrl')
        );
        $this->assertStringNotContainsString('//mobile-upload/', $response->json('uploadUrl'));
    }

    private function validPayload(): array
    {
        return [
            'accept' => 'image/jpg,image/jpeg,image/png,application/pdf',
            'multiple' => true,
            'maxFileSizeMb' => 10,
            'expiresInMinutes' => 15,
            'context' => [
                'origin' => 'posto-lancamento.manual',
                'document' => [
                    'numero_documento' => 'NF123456',
                    'posto_uuid' => '11111111-1111-4111-8111-111111111111',
                    'transportadora_uuid' => '22222222-2222-4222-8222-222222222222',
                    'produto_codigo' => 'FRETE',
                    'produto_uuid' => '33333333-3333-4333-8333-333333333333',
                    'peso_chegada' => 1234.56,
                    'valor' => 1500.75,
                ],
            ],
        ];
    }

    private function createUser(): User
    {
        $uuid = (string) Str::uuid();

        DB::table('auth.usuario')->insert([
            'uuid' => $uuid,
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'mobile-upload@example.com',
            'nome' => 'Usuario Mobile Upload',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->where('uuid', $uuid)->firstOrFail();
    }
}
