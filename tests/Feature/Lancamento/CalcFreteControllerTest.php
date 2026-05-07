<?php

namespace Tests\Feature\Lancamento;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Tests\TestCase;

class CalcFreteControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_returns_calc_frete_payload(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/calculo-frete', $this->payload());

        $response->assertOk()
            ->assertJson([
                'valor_recalculado' => 810.0,
                'valor_quebra' => 0.0,
                'valor_pagar' => 840.0,
                'total_desconto' => 240.0,
            ]);
    }

    public function test_store_route_uses_auth_sanctum_middleware(): void
    {
        $route = app('router')->getRoutes()->match(Request::create('/api/calculo-frete', 'POST'));

        $this->assertContains('auth:sanctum', $route->gatherMiddleware());
    }

    public function test_store_validates_peso_carga_greater_than_zero(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/calculo-frete', array_merge($this->payload(), [
                'peso_carga' => 0,
            ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['peso_carga'])
            ->assertJsonPath('errors.peso_carga.0', 'O peso de carga deve ser maior que zero.');
    }

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => preg_replace('/\D/', '', (string) fake()->unique()->numerify('111444777##')),
            'senha' => 'Senha@123',
            'email' => fake()->unique()->safeEmail(),
            'nome' => 'Usuario Calc Frete',
            'status' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'aplicar_quebra' => false,
            'recalcular_frete' => false,
            'tolerancia' => 0,
            'tipo_quebra' => 'P',
            'ppt_motorista' => 0,
            'valor_frete' => 1000,
            'valor_acrescimo' => 50,
            'gris' => 10,
            'irrf' => 20,
            'inss' => 30,
            'sest' => 40,
            'icms' => 15,
            'taxa' => 25,
            'peso_carga' => 1000,
            'peso_chegada' => 1000,
            'valor_mercadoria' => 5000,
            'valor_adiantamentos' => 100,
            'valor_pedagio' => 30,
            'valor_estadia' => 0,
            'outros' => 0,
            'pedagio_no_adiantamento' => false,
        ];
    }
}
