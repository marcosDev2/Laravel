<?php

namespace Tests\Feature\Auth;

use App\Models\Crm\Pessoa;
use App\Models\Crm\Telefone;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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
            'cpf' => '111.444.777-35',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Se o CPF/CNPJ existir e estiver ativo, enviaremos as instruções de redefinição.',
            ]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_esqueci_senha_via_app_sends_email_and_whatsapp_with_same_reset_token(): void
    {
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/base');
        config()->set('services.meta_webhook.jwt_key', 'segredo-meta');
        config()->set('auth.password_reset.frontend_url', 'https://app.example.com/reset-password');

        $pessoa = Pessoa::query()->create([
            'uuid' => (string) fake()->uuid(),
            'nome' => 'Usuario App',
            'pf_pj' => 'PF',
            'cpf_cnpj' => '61366374134',
            'ativo' => true,
        ]);

        Telefone::query()->create([
            'uuid' => (string) fake()->uuid(),
            'pessoa_uuid' => $pessoa->uuid,
            'tipo' => 'Celular',
            'telefone' => '(65) 99999-1234',
            'principal' => true,
            'ativo' => true,
        ]);

        $user = User::create([
            'pessoa_uuid' => $pessoa->uuid,
            'cpf' => '61366374134',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste.app@example.com',
            'nome' => 'Usuário App',
            'ativo' => true,
        ]);

        Notification::fake();
        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);

        $response = $this->postJson('/api/auth/esqueci-senha', [
            'cpf' => '613.663.741-34',
            'via_app' => true,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Se o CPF/CNPJ existir e estiver ativo, enviaremos as instruções de redefinição.',
            ]);

        $token = null;

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->assertIsString($token);

        Http::assertSent(function (Request $request) use ($token): bool {
            return $request->url() === 'https://whats.example.com/base/sendMessageRecoverPassword'
                && $request->method() === 'POST'
                && $request['to'] === '5565999991234'
                && $request['link'] === 'https://app.example.com/reset-password?token='.$token;
        });
    }

    public function test_password_reset_notification_uses_token_only_in_url_and_custom_portuguese_template(): void
    {
        $user = User::create([
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'ativo' => true,
        ]);

        Notification::fake();

        $this->postJson('/api/auth/esqueci-senha', [
            'cpf' => '111.444.777-35',
        ])->assertStatus(200);

        $actionUrl = null;
        $renderedHtml = null;
        $subject = null;
        $token = null;

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user, &$actionUrl, &$renderedHtml, &$subject, &$token): bool {
            $token = $notification->token;

            $mailMessage = $notification->toMail($user);
            $actionUrl = $mailMessage->viewData['resetUrl'] ?? $mailMessage->actionUrl;
            $renderedHtml = (string) $mailMessage->render();
            $subject = $mailMessage->subject;

            return true;
        });

        $this->assertNotNull($token);
        $this->assertIsString($actionUrl);
        $this->assertStringContainsString('/redefinir-senha?token=', $actionUrl);
        $this->assertStringContainsString('token='.$token, $actionUrl);
        $this->assertStringNotContainsString('email=', $actionUrl);

        parse_str((string) parse_url($actionUrl, PHP_URL_QUERY), $query);
        $this->assertSame(['token' => $token], $query);

        $this->assertIsString($renderedHtml);
        $expectedBrand = trim((string) config('mail.from.name', ''));

        if ($expectedBrand === '' || $expectedBrand === 'Example') {
            $expectedBrand = 'Aproms Net';
        }

        $this->assertSame('Redefinição de senha | '.$expectedBrand, $subject);
        $this->assertStringContainsString('Redefina sua senha com segurança', $renderedHtml);
        $this->assertStringContainsString('Redefinir senha', $renderedHtml);
        $this->assertStringContainsString('E-mail automático de segurança', $renderedHtml);
        $this->assertStringContainsString('Usuário Teste', $renderedHtml);
        $this->assertStringContainsString($expectedBrand, $renderedHtml);
        $this->assertStringContainsString('src="data:image/', $renderedHtml);
    }

    public function test_esqueci_senha_with_active_user_cnpj_returns_generic_message_and_sends_notification(): void
    {
        $user = User::create([
            'cpf' => '04369329000185',
            'senha' => Hash::make('Senha@123'),
            'email' => 'pj-reset@example.com',
            'nome' => 'Usuário PJ',
            'ativo' => true,
        ]);

        Notification::fake();

        $response = $this->postJson('/api/auth/esqueci-senha', [
            'cpf' => '04.369.329/0001-85',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Se o CPF/CNPJ existir e estiver ativo, enviaremos as instruções de redefinição.',
            ]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_esqueci_senha_with_nonexistent_cpf_returns_generic_message_without_notification(): void
    {
        Notification::fake();
        Http::fake();

        $response = $this->postJson('/api/auth/esqueci-senha', [
            'cpf' => '123.456.789-09',
            'via_app' => true,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Se o CPF/CNPJ existir e estiver ativo, enviaremos as instruções de redefinição.',
            ]);

        Notification::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_esqueci_senha_with_inactive_user_cpf_returns_generic_message_without_notification(): void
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
            'cpf' => '22178565026',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Se o CPF/CNPJ existir e estiver ativo, enviaremos as instruções de redefinição.',
            ]);

        Notification::assertNothingSent();
    }

    public function test_redefinir_senha_with_valid_token_updates_password_and_revokes_tokens(): void
    {
        $user = User::create([
            'cpf' => '12345678909',
            'senha' => Hash::make('Senha@123'),
            'email' => 'reset@example.com',
            'nome' => 'Usuário Reset',
            'ativo' => true,
        ]);

        $user->createToken('token-1', ['access']);
        $user->createToken('token-2', ['access']);

        Notification::fake();

        $this->postJson('/api/auth/esqueci-senha', [
            'cpf' => $user->cpf,
        ])->assertStatus(200);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->assertNotNull($token);

        $response = $this->postJson('/api/auth/redefinir-senha', [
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
            'token' => 'token-invalido',
            'password' => 'NovaSenha@123',
            'password_confirmation' => 'NovaSenha@123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['token'])
            ->assertJsonPath('errors.token.0', 'Não foi possível redefinir a senha com os dados informados.');

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('Senha@123', (string) $freshUser->senha));
        $this->assertSame(1, $freshUser->tokens()->count());
    }

    public function test_redefinir_senha_for_inactive_user_returns_validation_error(): void
    {
        $user = User::create([
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'inativo-reset@example.com',
            'nome' => 'Usuário Inativo',
            'ativo' => true,
        ]);

        Notification::fake();

        $this->postJson('/api/auth/esqueci-senha', [
            'cpf' => $user->cpf,
        ])->assertStatus(200);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->assertNotNull($token);

        $user->update([
            'ativo' => false,
        ]);

        $response = $this->postJson('/api/auth/redefinir-senha', [
            'token' => $token,
            'password' => 'NovaSenha@123',
            'password_confirmation' => 'NovaSenha@123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['token'])
            ->assertJsonPath('errors.token.0', 'Não foi possível redefinir a senha com os dados informados.');

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('Senha@123', (string) $freshUser->senha));
    }

    public function test_esqueci_senha_respects_rate_limiting(): void
    {
        Notification::fake();

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/auth/esqueci-senha', [
                'cpf' => '123.456.789-09',
            ])->assertStatus(200);
        }

        $response = $this->postJson('/api/auth/esqueci-senha', [
            'cpf' => '123.456.789-09',
        ]);

        $response->assertStatus(429)
            ->assertJson([
                'message' => 'Muitas tentativas de envio de redefinição. Tente novamente em instantes.',
            ]);
    }

    public function test_redefinir_senha_respects_rate_limiting(): void
    {
        $payload = [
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
