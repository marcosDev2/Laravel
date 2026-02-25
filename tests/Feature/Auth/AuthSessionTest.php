<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withMiddleware();
    }


    public function test_me_returns_authenticated_user_data(): void
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'uuid',
                'cpf',
                'email',
                'nome',
                'status',
            ])
            ->assertJson([
                'cpf' => '11144477735',
                'email' => 'teste@example.com',
                'nome' => 'Usuário Teste',
            ]);
    }


    public function test_refresh_returns_unauthorized_without_refresh_token(): void
    {
        $response = $this->postJson('/api/auth/refresh');

        $response->assertStatus(401)
            ->assertJson(['message' => 'Refresh token não encontrado.']);
    }


    public function test_logout_deletes_all_user_tokens(): void
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);

        $user->createToken('token1', ['access']);
        $user->createToken('token2', ['access']);

        $this->assertDatabaseCount('auth.personal_access_tokens', 2);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/logout');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Logout realizado com sucesso.']);

        $this->assertDatabaseMissing('auth.personal_access_tokens', [
            'tokenable_id' => $user->uuid,
        ]);
    }
}
