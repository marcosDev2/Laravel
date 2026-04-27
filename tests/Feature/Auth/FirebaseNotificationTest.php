<?php

namespace Tests\Feature\Auth;

use App\Models\Auth\FirebaseNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
