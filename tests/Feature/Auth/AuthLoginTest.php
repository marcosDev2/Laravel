<?php

namespace Tests\Feature\Auth;

use App\Models\Auth\TermsOfUse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withMiddleware();
    }

    public function test_login_with_valid_credentials_returns_success(): void
    {
        $term = TermsOfUse::create([
            'uuid' => (string) Str::uuid(),
            'titulo' => 'Termo App',
            'versao' => 'v1',
            'conteudo' => 'Conteudo do termo.',
            'ativo' => true,
            'vigente_em' => now()->subMinute(),
        ]);

        $user = User::create([
            'id' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'cpf' => '11144477735',
            'password' => 'Senha@123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'token_type',
                'expires_in',
                'refresh_expires_in',
                'user' => ['uuid'],
                'termos_uso' => ['aceitou_ultimo_termo', 'pendente_aceite', 'ultimo_termo'],
            ])
            ->assertJson(['token_type' => 'Bearer'])
            ->assertJsonPath('termos_uso.aceitou_ultimo_termo', false)
            ->assertJsonPath('termos_uso.ultimo_termo.uuid', $term->uuid)
            ->assertCookie('access_token')
            ->assertCookie('refresh_token');
    }

    public function test_login_with_valid_cnpj_returns_success(): void
    {
        User::create([
            'id' => (string) Str::uuid(),
            'cpf' => '04369329000185',
            'senha' => Hash::make('Senha@123'),
            'email' => 'pj-login@example.com',
            'nome' => 'Usuario PJ',
            'status' => true,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'cpf' => '04.369.329/0001-85',
            'password' => 'Senha@123',
        ]);

        $response->assertStatus(200)
            ->assertJson(['token_type' => 'Bearer'])
            ->assertCookie('access_token')
            ->assertCookie('refresh_token');
    }

    public function test_login_with_invalid_password_returns_unauthorized(): void
    {
        User::create([
            'id' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'cpf' => '11144477735',
            'password' => 'SenhaErrada',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'Credenciais inválidas.']);
    }

    public function test_login_with_nonexistent_cpf_returns_unauthorized(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'cpf' => '22178565026',
            'password' => 'Senha@123',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'Credenciais inválidas.']);
    }

    public function test_login_with_inactive_user_returns_unauthorized(): void
    {
        User::create([
            'id' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Inativo',
            'status' => false,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'cpf' => '11144477735',
            'password' => 'Senha@123',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'Credenciais inválidas.']);
    }

    public function test_login_without_required_fields_returns_validation_error(): void
    {
        $response = $this->postJson('/api/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['cpf', 'password']);
    }

    public function test_login_respects_rate_limiting(): void
    {
        User::create([
            'id' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'cpf' => '11144477735',
                'password' => 'SenhaErrada',
            ]);
        }

        $response = $this->postJson('/api/auth/login', [
            'cpf' => '11144477735',
            'password' => 'SenhaErrada',
        ]);

        $response->assertStatus(429)
            ->assertJson(['message' => 'Muitas tentativas de login. Tente novamente em instantes.']);
    }
}
