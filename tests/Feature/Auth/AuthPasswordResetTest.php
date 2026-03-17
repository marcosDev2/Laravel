<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withMiddleware();
    }

    public function test_esqueci_senha_with_active_user_returns_generic_message_and_sends_notification(): void
    {
        $user = User::create([
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'ativo' => true,
        ]);

        Notification::fake();

        $response = $this->postJson('/api/auth/esqueci-senha', [
            'email' => $user->email,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Se o e-mail existir e estiver ativo, enviaremos as instruções de redefinição.',
            ]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_esqueci_senha_with_nonexistent_email_returns_generic_message_without_notification(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/auth/esqueci-senha', [
            'email' => 'nao-existe@example.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Se o e-mail existir e estiver ativo, enviaremos as instruções de redefinição.',
            ]);

        Notification::assertNothingSent();
    }

    public function test_esqueci_senha_with_inactive_user_returns_generic_message_without_notification(): void
    {
        User::create([
            'cpf' => '22178565026',
            'senha' => Hash::make('Senha@123'),
            'email' => 'inativo@example.com',
            'nome' => 'Usuário Inativo',
            'ativo' => false,
        ]);

        Notification::fake();

        $response = $this->postJson('/api/auth/esqueci-senha', [
            'email' => 'inativo@example.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Se o e-mail existir e estiver ativo, enviaremos as instruções de redefinição.',
            ]);

        Notification::assertNothingSent();
    }

    public function test_redefinir_senha_with_valid_token_updates_password_and_revokes_tokens(): void
    {
        $user = User::create([
            'cpf' => '03234724074',
            'senha' => Hash::make('Senha@123'),
            'email' => 'reset@example.com',
            'nome' => 'Usuário Reset',
            'ativo' => true,
        ]);

        $user->createToken('token-1', ['access']);
        $user->createToken('token-2', ['access']);

        Notification::fake();

        $this->postJson('/api/auth/esqueci-senha', [
            'email' => $user->email,
        ])->assertStatus(200);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;
            return true;
        });

        $this->assertNotNull($token);

        $response = $this->postJson('/api/auth/redefinir-senha', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'NovaSenha@123',
            'password_confirmation' => 'NovaSenha@123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Senha redefinida com sucesso.',
            ]);

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('NovaSenha@123', (string) $freshUser->senha));
        $this->assertSame(0, $freshUser->tokens()->count());
    }

    public function test_redefinir_senha_with_invalid_token_returns_validation_error_and_keeps_password_and_tokens(): void
    {
        $user = User::create([
            'cpf' => '56367410018',
            'senha' => Hash::make('Senha@123'),
            'email' => 'token-invalido@example.com',
            'nome' => 'Usuário Token Inválido',
            'ativo' => true,
        ]);

        $user->createToken('token-1', ['access']);

        $response = $this->postJson('/api/auth/redefinir-senha', [
            'email' => $user->email,
            'token' => 'token-invalido',
            'password' => 'NovaSenha@123',
            'password_confirmation' => 'NovaSenha@123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.email.0', 'Não foi possível redefinir a senha com os dados informados.');

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('Senha@123', (string) $freshUser->senha));
        $this->assertSame(1, $freshUser->tokens()->count());
    }

    public function test_redefinir_senha_for_inactive_user_returns_validation_error(): void
    {
        $user = User::create([
            'cpf' => '00480392000',
            'senha' => Hash::make('Senha@123'),
            'email' => 'inativo-reset@example.com',
            'nome' => 'Usuário Inativo',
            'ativo' => false,
        ]);

        $response = $this->postJson('/api/auth/redefinir-senha', [
            'email' => $user->email,
            'token' => 'token-qualquer',
            'password' => 'NovaSenha@123',
            'password_confirmation' => 'NovaSenha@123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.email.0', 'Não foi possível redefinir a senha com os dados informados.');

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('Senha@123', (string) $freshUser->senha));
    }

    public function test_esqueci_senha_respects_rate_limiting(): void
    {
        Notification::fake();

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/auth/esqueci-senha', [
                'email' => 'limite@example.com',
            ])->assertStatus(200);
        }

        $response = $this->postJson('/api/auth/esqueci-senha', [
            'email' => 'limite@example.com',
        ]);

        $response->assertStatus(429)
            ->assertJson([
                'message' => 'Muitas tentativas de envio de redefinição. Tente novamente em instantes.',
            ]);
    }

    public function test_redefinir_senha_respects_rate_limiting(): void
    {
        $payload = [
            'email' => 'limite-reset@example.com',
            'token' => 'token-invalido',
            'password' => 'NovaSenha@123',
            'password_confirmation' => 'NovaSenha@123',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/redefinir-senha', $payload)
                ->assertStatus(422);
        }

        $response = $this->postJson('/api/auth/redefinir-senha', $payload);

        $response->assertStatus(429)
            ->assertJson([
                'message' => 'Muitas tentativas de redefinição de senha. Tente novamente em instantes.',
            ]);
    }
}
