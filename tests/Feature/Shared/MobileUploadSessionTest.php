<?php

namespace Tests\Feature\Shared;

use App\Services\Shared\MobileUploadSession\PostoLancamentoManualMobileUploadHandler;
use App\Models\Shared\MobileUploadSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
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
        Storage::fake((string) config('filesystems.default'));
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

    public function test_show_returns_pending_session_without_authentication(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-28 11:15:00', config('app.timezone')));

        $session = $this->createSession([
            'expires_at' => now()->addMinutes(15),
        ]);

        $response = $this->getJson(self::ENDPOINT.'/'.$session->session_id);

        $response->assertOk()
            ->assertJsonPath('sessionId', $session->session_id)
            ->assertJsonPath('uploadUrl', 'https://front.aproms.com.br/mobile-upload/'.$session->session_id)
            ->assertJsonPath('status', MobileUploadSession::STATUS_PENDING)
            ->assertJsonPath('accept', $session->accept)
            ->assertJsonPath('multiple', true)
            ->assertJsonPath('maxFileSizeMb', 10)
            ->assertJsonPath('expiresAt', '2026-04-28T15:30:00.000Z')
            ->assertJsonMissingPath('context');

        $this->assertSame($this->responseKeys(), array_keys($response->json()));
    }

    public function test_show_returns_404_when_session_does_not_exist(): void
    {
        $response = $this->getJson(self::ENDPOINT.'/'.str_repeat('a', 32));

        $response->assertNotFound()
            ->assertJsonPath('message', 'Sessao de upload mobile nao encontrada.');
    }

    public function test_show_returns_expired_session_status(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-28 11:15:00', config('app.timezone')));

        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_EXPIRED,
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->getJson(self::ENDPOINT.'/'.$session->session_id);

        $response->assertOk()
            ->assertJsonPath('status', MobileUploadSession::STATUS_EXPIRED)
            ->assertJsonPath('sessionId', $session->session_id);

        $this->assertSame($this->responseKeys(), array_keys($response->json()));
    }

    public function test_show_marks_expired_pending_session_before_responding(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-28 11:15:00', config('app.timezone')));

        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_PENDING,
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->getJson(self::ENDPOINT.'/'.$session->session_id);

        $response->assertOk()
            ->assertJsonPath('status', MobileUploadSession::STATUS_EXPIRED);

        $this->assertDatabaseHas('mobile_upload_sessions', [
            'session_id' => $session->session_id,
            'status' => MobileUploadSession::STATUS_EXPIRED,
        ]);
    }

    public function test_show_upload_url_uses_configured_frontend_url_without_duplicate_slash(): void
    {
        config(['mobile_upload.frontend_url' => 'https://mobile.aproms.com.br/']);

        $session = $this->createSession();

        $response = $this->getJson(self::ENDPOINT.'/'.$session->session_id);

        $response->assertOk();

        $this->assertSame(
            'https://mobile.aproms.com.br/mobile-upload/'.$session->session_id,
            $response->json('uploadUrl')
        );
        $this->assertStringNotContainsString('//mobile-upload/', $response->json('uploadUrl'));
    }

    public function test_public_mobile_upload_show_route_remains_accessible_even_for_authenticated_inactive_user(): void
    {
        $session = $this->createSession();
        $inactiveUser = $this->createUser(active: false);

        $response = $this->actingAs($inactiveUser, 'sanctum')
            ->getJson(self::ENDPOINT.'/'.$session->session_id);

        $response->assertOk()
            ->assertJsonPath('sessionId', $session->session_id)
            ->assertJsonPath('status', MobileUploadSession::STATUS_PENDING);
    }

    public function test_upload_accepts_valid_pdf_file(): void
    {
        $session = $this->createSession();

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('documento.pdf', 120, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJson([
                'sessionId' => $session->session_id,
                'status' => MobileUploadSession::STATUS_COMPLETED,
                'filesCount' => 1,
            ]);

        $this->assertSame(MobileUploadSession::STATUS_COMPLETED, $session->fresh()->status);

        $file = $session->files()->firstOrFail();
        $this->assertSame('documento.pdf', $file->original_name);
        $this->assertSame('application/pdf', $file->mime_type);
        $this->assertStoredFileExists((string) $file->disk, $file->path);
    }

    public function test_upload_accepts_valid_jpg_jpeg_and_png_images(): void
    {
        $session = $this->createSession();

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('foto-jpg.jpg', 20, 'image/jpg'),
                UploadedFile::fake()->image('foto-jpeg.jpeg'),
                UploadedFile::fake()->image('foto-png.png'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('filesCount', 3)
            ->assertJsonPath('status', MobileUploadSession::STATUS_COMPLETED);

        $this->assertSame(3, $session->files()->count());
        $this->assertEqualsCanonicalizing(
            ['image/jpeg', 'image/jpeg', 'image/png'],
            $session->files()->pluck('mime_type')->all()
        );
    }

    public function test_upload_accepts_multiple_files_when_session_allows_multiple(): void
    {
        $session = $this->createSession(['multiple' => true]);

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('primeiro.pdf', 20, 'application/pdf'),
                UploadedFile::fake()->create('segundo.pdf', 20, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('filesCount', 2);

        $this->assertSame(2, $session->files()->count());
    }

    public function test_upload_rejects_multiple_files_when_session_does_not_allow_multiple(): void
    {
        $session = $this->createSession(['multiple' => false]);

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('primeiro.pdf', 20, 'application/pdf'),
                UploadedFile::fake()->create('segundo.pdf', 20, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['files']);

        $this->assertSame(MobileUploadSession::STATUS_PENDING, $session->fresh()->status);
        $this->assertSame(0, $session->files()->count());
    }

    public function test_upload_rejects_invalid_mime_type(): void
    {
        $session = $this->createSession();

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('script.txt', 20, 'text/plain'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['files.0']);

        $this->assertSame(MobileUploadSession::STATUS_PENDING, $session->fresh()->status);
    }

    public function test_upload_rejects_file_larger_than_session_max_file_size(): void
    {
        $session = $this->createSession(['max_file_size_mb' => 1]);

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('grande.pdf', 2048, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['files.0']);

        $this->assertSame(MobileUploadSession::STATUS_PENDING, $session->fresh()->status);
    }

    public function test_upload_returns_404_when_session_does_not_exist(): void
    {
        $response = $this->post(self::ENDPOINT.'/'.str_repeat('b', 32).'/files', [
            'files' => [
                UploadedFile::fake()->create('documento.pdf', 20, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertNotFound()
            ->assertJsonPath('message', 'Sessao de upload mobile nao encontrada.');
    }

    public function test_upload_blocks_expired_session(): void
    {
        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_EXPIRED,
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('documento.pdf', 20, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertStatus(410)
            ->assertJsonPath('message', 'Sessao de upload mobile expirada.');
    }

    public function test_upload_marks_pending_expired_session_and_blocks_upload(): void
    {
        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_PENDING,
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('documento.pdf', 20, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertStatus(410);
        $this->assertSame(MobileUploadSession::STATUS_EXPIRED, $session->fresh()->status);
    }

    public function test_upload_blocks_completed_session(): void
    {
        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_COMPLETED,
        ]);

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('documento.pdf', 20, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertStatus(409)
            ->assertJsonPath('message', 'Sessao de upload mobile ja concluida.');
    }

    public function test_upload_persists_files_in_storage_and_database(): void
    {
        $session = $this->createSession();

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('comprovante.pdf', 20, 'application/pdf'),
                UploadedFile::fake()->image('canhoto.png'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('filesCount', 2);

        $this->assertDatabaseHas('mobile_upload_sessions', [
            'session_id' => $session->session_id,
            'status' => MobileUploadSession::STATUS_COMPLETED,
        ]);

        $files = $session->files()->orderBy('original_name')->get();
        $this->assertCount(2, $files);
        $pathSessionId = Str::slug($session->session_id, '-');

        foreach ($files as $file) {
            $this->assertStringStartsWith('mobile-upload-sessions/'.$pathSessionId.'/files/', $file->path);
            $this->assertDatabaseHas('mobile_upload_files', [
                'id' => $file->id,
                'mobile_upload_session_id' => $session->id,
                'original_name' => $file->original_name,
                'path' => $file->path,
                'disk' => $file->disk,
            ]);
            $this->assertStoredFileExists((string) $file->disk, $file->path);
        }
    }

    public function test_upload_calls_known_context_handler_for_posto_lancamento_manual_origin(): void
    {
        $session = $this->createSession();

        $handler = \Mockery::mock(PostoLancamentoManualMobileUploadHandler::class);
        $handler->shouldReceive('origin')
            ->atLeast()
            ->once()
            ->andReturn('posto-lancamento.manual');
        $handler->shouldReceive('handle')
            ->once()
            ->with(
                \Mockery::on(fn (MobileUploadSession $handledSession): bool => $handledSession->is($session)),
                1
            )
            ->andReturn(['status' => 'logged']);

        $this->app->instance(PostoLancamentoManualMobileUploadHandler::class, $handler);

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('documento.pdf', 20, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('status', MobileUploadSession::STATUS_COMPLETED)
            ->assertJsonPath('filesCount', 1);
    }

    public function test_upload_with_unknown_origin_does_not_break_and_logs_no_handler(): void
    {
        Log::spy();

        $session = $this->createSession([
            'context' => [
                'origin' => 'origem.desconhecida',
                'document' => [
                    'numero_documento' => 'NF999',
                ],
            ],
        ]);

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('documento.pdf', 20, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('status', MobileUploadSession::STATUS_COMPLETED)
            ->assertJsonPath('filesCount', 1);

        $this->assertSame(MobileUploadSession::STATUS_COMPLETED, $session->fresh()->status);
        $this->assertSame(1, $session->files()->count());

        Log::shouldHaveReceived('info')->once()->with(
            'mobile_upload.context_handler.skipped',
            \Mockery::on(fn (array $context): bool => $context['sessionId'] === $session->session_id
                && $context['origin'] === 'origem.desconhecida'
                && $context['filesCount'] === 1
                && $context['handlerResult'] === 'no_handler')
        );
    }

    public function test_handler_errors_do_not_cause_file_loss_or_revert_completed_session(): void
    {
        Log::spy();

        $session = $this->createSession();

        $handler = \Mockery::mock(PostoLancamentoManualMobileUploadHandler::class);
        $handler->shouldReceive('origin')
            ->atLeast()
            ->once()
            ->andReturn('posto-lancamento.manual');
        $handler->shouldReceive('handle')
            ->once()
            ->andThrow(new \RuntimeException('handler failure'));

        $this->app->instance(PostoLancamentoManualMobileUploadHandler::class, $handler);

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('documento.pdf', 20, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('status', MobileUploadSession::STATUS_COMPLETED)
            ->assertJsonPath('filesCount', 1);

        $this->assertSame(MobileUploadSession::STATUS_COMPLETED, $session->fresh()->status);

        $file = $session->files()->firstOrFail();
        $this->assertStoredFileExists((string) $file->disk, $file->path);

        Log::shouldHaveReceived('error')->with(
            'mobile_upload.context_handler.failed',
            \Mockery::on(fn (array $context): bool => $context['sessionId'] === $session->session_id
                && $context['origin'] === 'posto-lancamento.manual'
                && $context['filesCount'] === 1
                && $context['handlerResult'] === 'failed'
                && $context['error'] === 'handler failure')
        );
    }

    public function test_upload_logs_context_for_posto_lancamento_manual_handler(): void
    {
        Log::spy();

        $session = $this->createSession();

        $response = $this->post(self::ENDPOINT.'/'.$session->session_id.'/files', [
            'files' => [
                UploadedFile::fake()->create('documento.pdf', 20, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('status', MobileUploadSession::STATUS_COMPLETED);

        Log::shouldHaveReceived('info')->with(
            'mobile_upload.context_handler.posto_lancamento_manual.received',
            \Mockery::on(fn (array $context): bool => $context['sessionId'] === $session->session_id
                && $context['origin'] === 'posto-lancamento.manual'
                && $context['filesCount'] === 1
                && $context['handlerResult'] === 'logged'
                && ($context['document']['numero_documento'] ?? null) === 'NF123456'
                && ($context['document']['posto_uuid'] ?? null) === '11111111-1111-4111-8111-111111111111')
        );

        Log::shouldHaveReceived('info')->with(
            'mobile_upload.context_handler.processed',
            \Mockery::on(fn (array $context): bool => $context['sessionId'] === $session->session_id
                && $context['origin'] === 'posto-lancamento.manual'
                && $context['filesCount'] === 1
                && $context['handler'] === PostoLancamentoManualMobileUploadHandler::class
                && $context['handlerResult'] === 'logged')
        );
    }

    public function test_files_returns_uploaded_files_in_base64_when_session_is_completed(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-28 12:00:00', 'UTC'));

        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_COMPLETED,
        ]);

        $firstContent = 'primeiro arquivo pdf';
        $secondContent = 'segunda imagem png';

        $firstFile = $session->files()->create([
            'original_name' => 'documento.pdf',
            'mime_type' => 'application/pdf',
            'size' => 12000,
            'path' => 'mobile-upload-sessions/'.$session->session_id.'/files/documento.pdf',
            'disk' => (string) config('filesystems.default'),
            'last_modified' => 1777390200000,
        ]);
        $firstFile->forceFill([
            'created_at' => Carbon::parse('2026-04-28 12:00:00', 'UTC'),
            'updated_at' => Carbon::parse('2026-04-28 12:00:00', 'UTC'),
        ])->save();

        $secondFile = $session->files()->create([
            'original_name' => 'imagem.png',
            'mime_type' => 'image/png',
            'size' => 3400,
            'path' => 'mobile-upload-sessions/'.$session->session_id.'/files/imagem.png',
            'disk' => (string) config('filesystems.default'),
            'last_modified' => null,
        ]);
        $secondFile->forceFill([
            'created_at' => Carbon::parse('2026-04-28 12:00:01', 'UTC'),
            'updated_at' => Carbon::parse('2026-04-28 12:00:01', 'UTC'),
        ])->save();

        Storage::disk((string) config('filesystems.default'))->put($firstFile->path, $firstContent);
        Storage::disk((string) config('filesystems.default'))->put($secondFile->path, $secondContent);

        $response = $this->getJson(self::ENDPOINT.'/'.$session->session_id.'/files');

        $response->assertOk()
            ->assertJsonCount(2, 'files')
            ->assertJsonPath('files.0.name', 'documento.pdf')
            ->assertJsonPath('files.0.type', 'application/pdf')
            ->assertJsonPath('files.0.size', 12000)
            ->assertJsonPath('files.0.lastModified', 1777390200000)
            ->assertJsonPath('files.0.contentBase64', base64_encode($firstContent))
            ->assertJsonPath('files.1.name', 'imagem.png')
            ->assertJsonPath('files.1.type', 'image/png')
            ->assertJsonPath('files.1.size', 3400)
            ->assertJsonPath('files.1.lastModified', (int) Carbon::parse('2026-04-28 12:00:01', 'UTC')->valueOf())
            ->assertJsonPath('files.1.contentBase64', base64_encode($secondContent));

        $this->assertSame(['files'], array_keys($response->json()));
        $this->assertSame(
            ['name', 'type', 'size', 'lastModified', 'contentBase64'],
            array_keys($response->json('files.0'))
        );
        $this->assertStringStartsNotWith('data:', $response->json('files.0.contentBase64'));
        $this->assertSame(
            ['documento.pdf', 'imagem.png'],
            array_column($response->json('files'), 'name')
        );
    }

    public function test_files_returns_404_when_session_does_not_exist(): void
    {
        $response = $this->getJson(self::ENDPOINT.'/'.str_repeat('c', 32).'/files');

        $response->assertNotFound()
            ->assertJsonPath('message', 'Sessao de upload mobile nao encontrada.');
    }

    public function test_files_blocks_expired_session(): void
    {
        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_EXPIRED,
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->getJson(self::ENDPOINT.'/'.$session->session_id.'/files');

        $response->assertStatus(410)
            ->assertJsonPath('message', 'Sessao de upload mobile expirada.');
    }

    public function test_files_marks_pending_expired_session_and_blocks_access(): void
    {
        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_PENDING,
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->getJson(self::ENDPOINT.'/'.$session->session_id.'/files');

        $response->assertStatus(410)
            ->assertJsonPath('message', 'Sessao de upload mobile expirada.');

        $this->assertSame(MobileUploadSession::STATUS_EXPIRED, $session->fresh()->status);
    }

    public function test_files_returns_409_when_session_is_pending(): void
    {
        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_PENDING,
        ]);

        $response = $this->getJson(self::ENDPOINT.'/'.$session->session_id.'/files');

        $response->assertStatus(409)
            ->assertJsonPath('message', 'Sessao de upload mobile ainda nao esta concluida.');
    }

    public function test_files_returns_500_when_database_file_is_missing_in_storage(): void
    {
        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_COMPLETED,
        ]);

        $session->files()->create([
            'original_name' => 'documento.pdf',
            'mime_type' => 'application/pdf',
            'size' => 12000,
            'path' => 'mobile-upload-sessions/'.$session->session_id.'/files/documento-ausente.pdf',
            'disk' => (string) config('filesystems.default'),
            'last_modified' => 1777390200000,
        ]);

        $response = $this->getJson(self::ENDPOINT.'/'.$session->session_id.'/files');

        $response->assertStatus(500)
            ->assertJsonPath('message', 'Inconsistencia de armazenamento dos arquivos da sessao mobile.');
    }

    public function test_expire_action_marks_overdue_pending_session_as_expired_and_returns_updated_count(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-29 10:00:00', 'UTC'));
        Log::spy();

        $expiredSession = $this->createSession([
            'status' => MobileUploadSession::STATUS_PENDING,
            'expires_at' => now()->subMinute(),
        ]);
        $activeSession = $this->createSession([
            'status' => MobileUploadSession::STATUS_PENDING,
            'expires_at' => now()->addMinute(),
        ]);
        $completedSession = $this->createSession([
            'status' => MobileUploadSession::STATUS_COMPLETED,
            'expires_at' => now()->subMinute(),
        ]);

        $updatedCount = app(\App\Actions\Shared\MobileUploadSession\ExpireMobileUploadSessionsAction::class)->execute();

        $this->assertSame(1, $updatedCount);
        $this->assertSame(MobileUploadSession::STATUS_EXPIRED, $expiredSession->fresh()->status);
        $this->assertSame(MobileUploadSession::STATUS_PENDING, $activeSession->fresh()->status);
        $this->assertSame(MobileUploadSession::STATUS_COMPLETED, $completedSession->fresh()->status);

        Log::shouldHaveReceived('info')->once()->with(
            'mobile_upload.sessions.expired',
            \Mockery::on(fn (array $context): bool => $context['expired_count'] === 1)
        );
    }

    public function test_expire_action_keeps_non_overdue_pending_session_pending(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-29 10:00:00', 'UTC'));

        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_PENDING,
            'expires_at' => now()->addMinutes(5),
        ]);

        $updatedCount = app(\App\Actions\Shared\MobileUploadSession\ExpireMobileUploadSessionsAction::class)->execute();

        $this->assertSame(0, $updatedCount);
        $this->assertSame(MobileUploadSession::STATUS_PENDING, $session->fresh()->status);
    }

    public function test_expire_action_keeps_overdue_completed_session_completed(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-29 10:00:00', 'UTC'));

        $session = $this->createSession([
            'status' => MobileUploadSession::STATUS_COMPLETED,
            'expires_at' => now()->subMinutes(10),
        ]);

        $updatedCount = app(\App\Actions\Shared\MobileUploadSession\ExpireMobileUploadSessionsAction::class)->execute();

        $this->assertSame(0, $updatedCount);
        $this->assertSame(MobileUploadSession::STATUS_COMPLETED, $session->fresh()->status);
    }

    public function test_expire_command_executes_without_errors(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-29 10:00:00', 'UTC'));

        $this->createSession([
            'status' => MobileUploadSession::STATUS_PENDING,
            'expires_at' => now()->subMinute(),
        ]);

        $this->artisan('mobile-upload:expire-sessions')
            ->expectsOutput('Sessoes de upload mobile expiradas: 1.')
            ->assertExitCode(0);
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

    private function createUser(bool $active = true): User
    {
        $uuid = (string) Str::uuid();

        DB::table('auth.usuario')->insert([
            'uuid' => $uuid,
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'mobile-upload@example.com',
            'nome' => 'Usuario Mobile Upload',
            'ativo' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->where('uuid', $uuid)->firstOrFail();
    }

    private function createSession(array $overrides = []): MobileUploadSession
    {
        return MobileUploadSession::query()->create(array_merge([
            'session_id' => Str::random(32),
            'status' => MobileUploadSession::STATUS_PENDING,
            'accept' => 'image/jpg,image/jpeg,image/png,application/pdf',
            'multiple' => true,
            'max_file_size_mb' => 10,
            'expires_at' => now()->addMinutes(15),
            'context' => $this->validPayload()['context'],
        ], $overrides));
    }

    private function responseKeys(): array
    {
        return [
            'sessionId',
            'uploadUrl',
            'status',
            'accept',
            'multiple',
            'maxFileSizeMb',
            'expiresAt',
        ];
    }

    private function assertStoredFileExists(string $disk, string $path): void
    {
        $this->assertTrue(
            Storage::disk($disk)->exists($path),
            sprintf('Expected stored file to exist on disk [%s]: %s', $disk, $path)
        );
    }
}
