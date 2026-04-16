<?php

namespace Tests\Feature\Auth;

use App\Models\Auth\TermsOfUse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthTermsOfUseTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_current_terms_returns_term_and_pending_status_for_user(): void
    {
        $user = $this->createUser();
        $term = $this->createCurrentTerm('v2');

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/auth/termos-uso/atual');

        $response->assertOk()
            ->assertJsonPath('aceitou_ultimo_termo', false)
            ->assertJsonPath('termo.uuid', $term->uuid)
            ->assertJsonPath('termo.versao', 'v2')
            ->assertJsonPath('termo.conteudo', 'Conteudo da versao v2');
    }

    public function test_accept_terms_persists_acceptance_and_returns_updated_summary(): void
    {
        $user = $this->createUser();
        $term = $this->createCurrentTerm('v3');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/termos-uso/aceite', [
                'termo_uuid' => $term->uuid,
            ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Termos aceitos com sucesso.')
            ->assertJsonPath('termos_uso.aceitou_ultimo_termo', true)
            ->assertJsonPath('termos_uso.pendente_aceite', false)
            ->assertJsonPath('termos_uso.ultimo_termo.uuid', $term->uuid);

        $this->assertDatabaseHas('auth.terms_of_use_acceptances', [
            'user_uuid' => $user->uuid,
            'term_uuid' => $term->uuid,
            'origem' => 'app',
        ]);
    }

    public function test_accept_terms_rejects_outdated_term_uuid(): void
    {
        $user = $this->createUser();
        $outdated = TermsOfUse::create([
            'uuid' => (string) Str::uuid(),
            'titulo' => 'Termo antigo',
            'versao' => 'v1',
            'conteudo' => 'Conteudo antigo',
            'ativo' => true,
            'vigente_em' => now()->subDays(2),
        ]);
        $this->createCurrentTerm('v2');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/termos-uso/aceite', [
                'termo_uuid' => $outdated->uuid,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['termo_uuid']);
    }

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'termos@example.com',
            'nome' => 'Usuario Termos',
            'ativo' => true,
        ]);
    }

    private function createCurrentTerm(string $version): TermsOfUse
    {
        return TermsOfUse::create([
            'uuid' => (string) Str::uuid(),
            'titulo' => 'Termo de Uso App',
            'versao' => $version,
            'conteudo' => "Conteudo da versao {$version}",
            'ativo' => true,
            'vigente_em' => now()->subMinute(),
        ]);
    }
}
