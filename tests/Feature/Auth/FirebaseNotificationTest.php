<?php

namespace Tests\Feature\Auth;

use App\Models\Auth\FirebaseNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use App\Services\Push\FirebaseNotificationService;
use Tests\TestCase;

class FirebaseNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_on_change_updates_user_fcm_token(): void
    {
        $user = $this->makeUser('11144477735', 'firebase.user@example.com');

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/notificacaoFirebase/onChange', [
                'fcm_token' => 'novo-device-token',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.fcm_token', 'novo-device-token');

        $this->assertDatabaseHas('auth.usuario', [
            'uuid' => $user->uuid,
            'fcm_token' => 'novo-device-token',
        ]);
    }

    public function test_list_show_and_mark_all_notifications_for_authenticated_user(): void
    {
        $user = $this->makeUser('22233344456', 'inbox@example.com');

        $first = FirebaseNotification::create([
            'user_uuid' => $user->uuid,
            'titulo' => 'Primeira',
            'mensagem' => 'Mensagem 1',
            'data' => ['route' => '/detalhe'],
            'status_leitura' => false,
        ]);

        FirebaseNotification::create([
            'user_uuid' => $user->uuid,
            'titulo' => 'Segunda',
            'mensagem' => 'Mensagem 2',
            'data' => ['route' => '/home'],
            'status_leitura' => false,
        ]);

        $list = $this->actingAs($user, 'sanctum')
            ->getJson('/api/notificacaoFirebase/mensagem');

        $list->assertOk()
            ->assertJsonCount(2, 'data');

        $show = $this->actingAs($user, 'sanctum')
            ->getJson("/api/notificacaoFirebase/mensagem/{$first->uuid}");

        $show->assertOk()
            ->assertJsonPath('data.uuid', $first->uuid)
            ->assertJsonPath('data.status_leitura', true);

        $markAll = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/notificacaoFirebase/updateTotalLeitura');

        $markAll->assertOk()
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.updated', 1);
    }

    public function test_show_returns_clean_not_found_when_notification_does_not_belong_to_user(): void
    {
        $user = $this->makeUser('22233344456', 'inbox@example.com');
        $otherUser = $this->makeUser('33344455567', 'other@example.com');
        $notification = FirebaseNotification::create([
            'user_uuid' => $otherUser->uuid,
            'titulo' => 'Privada',
            'mensagem' => 'Mensagem privada',
            'data' => [],
            'status_leitura' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/notificacaoFirebase/mensagem/{$notification->uuid}");

        $response->assertStatus(404)
            ->assertJsonPath('message', 'Notificação não encontrada.');
    }

    public function test_notify_user_includes_notification_uuid_in_firebase_payload_and_record_data(): void
    {
        Cache::flush();

        config()->set('services.firebase.project_id', 'firebase-mobile-register');
        config()->set('services.firebase.service_account_json', $this->firebaseServiceAccountJson());
        config()->set('services.firebase.token_uri', 'https://oauth2.googleapis.com/token');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
            'https://fcm.googleapis.com/*' => Http::response([
                'name' => 'projects/firebase-mobile-register/messages/123',
            ], 200),
        ]);

        $user = $this->makeUser('44455566678', 'push@example.com');
        $user->update([
            'fcm_token' => 'device-token-123',
        ]);

        $result = app(FirebaseNotificationService::class)->notifyUser($user, [
            'title' => 'Cadastro aprovado',
            'body' => 'Seu cadastro foi aprovado.',
        ], [
            'context' => 'mobile_register',
            'status' => 'A',
        ]);

        $notification = FirebaseNotification::query()->where('uuid', $result['notification_uuid'])->first();

        $this->assertNotNull($notification);
        $this->assertSame($notification->uuid, data_get($notification->data, 'notification_uuid'));
        $this->assertSame($notification->uuid, data_get($notification->data, 'message_uuid'));
        $this->assertSame('/notificacaoFirebase/mensagem/'.$notification->uuid, data_get($notification->data, 'route'));

        Http::assertSent(function ($request) use ($notification): bool {
            return str_contains($request->url(), '/messages:send')
                && data_get($request, 'message.data.notification_uuid') === $notification->uuid
                && data_get($request, 'message.data.message_uuid') === $notification->uuid
                && data_get($request, 'message.data.route') === '/notificacaoFirebase/mensagem/'.$notification->uuid;
        });
    }

    public function test_login_updates_fcm_token_when_provided(): void
    {
        $user = $this->makeUser('52998224725', 'login.firebase@example.com');

        $response = $this->postJson('/api/auth/login', [
            'cpf' => '52998224725',
            'password' => 'Senha@123',
            'fcm_token' => 'token-no-login',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('auth.usuario', [
            'uuid' => $user->uuid,
            'fcm_token' => 'token-no-login',
        ]);
    }

    private function makeUser(string $cpf, string $email): User
    {
        return User::create([
            'cpf' => $cpf,
            'email' => $email,
            'nome' => 'Usuario Firebase',
            'senha' => 'Senha@123',
            'ativo' => true,
        ]);
    }

    private function firebaseServiceAccountJson(): string
    {
        $privateKey = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        if ($privateKey === false) {
            throw new \RuntimeException('Falha ao gerar chave privada para teste do Firebase.');
        }

        openssl_pkey_export($privateKey, $exportedKey);

        return json_encode([
            'type' => 'service_account',
            'project_id' => 'firebase-mobile-register',
            'private_key_id' => 'test-key-id',
            'private_key' => $exportedKey,
            'client_email' => 'firebase-mobile-register@test-project.iam.gserviceaccount.com',
            'client_id' => '123456789',
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ], JSON_THROW_ON_ERROR);
    }
}
