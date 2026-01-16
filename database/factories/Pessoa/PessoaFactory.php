<?php

namespace Database\Factories\Pessoa;

use App\Models\Pessoa\Classificacao;
use App\Models\Pessoa\GrupoEmpresarial;
use App\Models\Pessoa\Regiao;
use Illuminate\Database\Eloquent\Factories\Factory;
use Str;

class PessoaFactory extends Factory
{
    public function definition(): array
    {
        $pfPj = $this->faker->randomElement(['PF', 'PJ']);
        $internacional = $this->faker->boolean(10); // 10% internacional

        return [
            'uuid' => Str::uuid(),
            'internacional' => $internacional,
            'ruc' => $internacional ? $this->faker->unique()->numerify('##########-#') : null,
            'cpf_cnpj' => !$internacional ? ($pfPj === 'PF' 
                ? $this->faker->unique()->numerify('###.###.###-##') 
                : $this->faker->unique()->numerify('##.###.###/####-##')) : null,
            'pf_pj' => $pfPj,
            'nome' => $pfPj === 'PF' ? $this->faker->name() : $this->faker->company(),
            'cliente' => $this->faker->boolean(70),
            'fornecedor' => $this->faker->boolean(30),
            'frota' => $this->faker->boolean(20),
            'motorista' => $this->faker->boolean(15),
            'transportadora' => $this->faker->boolean(25),
            'posto' => $this->faker->boolean(10),
            'prospect' => $this->faker->boolean(20),
            'socio' => $this->faker->boolean(10),
            'grupo_empresarial_id' => GrupoEmpresarial::inRandomOrder()->first()?->id,
            'classificacao_id' => Classificacao::inRandomOrder()->first()?->id,
            'regiao_id' => Regiao::inRandomOrder()->first()?->id,
            'ativo' => $this->faker->boolean(90),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Pessoa Física
     */
    public function pessoaFisica(): static
    {
        return $this->state(fn (array $attributes) => [
            'pf_pj' => 'PF',
            'cpf_cnpj' => $this->faker->unique()->numerify('###.###.###-##'),
            'nome' => $this->faker->name(),
        ]);
    }

    /**
     * Pessoa Jurídica
     */
    public function pessoaJuridica(): static
    {
        return $this->state(fn (array $attributes) => [
            'pf_pj' => 'PJ',
            'cpf_cnpj' => $this->faker->unique()->numerify('##.###.###/####-##'),
            'nome' => $this->faker->company(),
        ]);
    }

    /**
     * Cliente
     */
    public function cliente(): static
    {
        return $this->state(fn (array $attributes) => [
            'cliente' => true,
        ]);
    }

    /**
     * Fornecedor
     */
    public function fornecedor(): static
    {
        return $this->state(fn (array $attributes) => [
            'fornecedor' => true,
        ]);
    }

    /**
     * Motorista
     */
    public function motorista(): static
    {
        return $this->state(fn (array $attributes) => [
            'motorista' => true,
            'pf_pj' => 'PF',
        ]);
    }

    /**
     * Transportadora
     */
    public function transportadora(): static
    {
        return $this->state(fn (array $attributes) => [
            'transportadora' => true,
            'pf_pj' => 'PJ',
        ]);
    }

    /**
     * Posto
     */
    public function posto(): static
    {
        return $this->state(fn (array $attributes) => [
            'posto' => true,
            'pf_pj' => 'PJ',
        ]);
    }

    /**
     * Internacional
     */
    public function internacional(): static
    {
        return $this->state(fn (array $attributes) => [
            'internacional' => true,
            'ruc' => $this->faker->unique()->numerify('##########-#'),
            'cpf_cnpj' => null,
        ]);
    }
}
