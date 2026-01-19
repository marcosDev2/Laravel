<?php

namespace Database\Factories\Pessoa;

use App\Models\Pessoa\Classificacao;
use App\Models\Pessoa\GrupoEmpresarial;
use App\Models\Pessoa\Regiao;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PessoaFactory extends Factory
{
    public function definition(): array
    {
        $pfPj = $this->faker->randomElement(['PF', 'PJ']);
        $internacional = $this->faker->boolean(10);

        return [
            'uuid' => (string) Str::uuid(),

            'internacional' => $internacional,

            'ruc' => $internacional
                ? $this->faker->numerify('##########-#')
                : null,

            'cpf_cnpj' => !$internacional
                ? ($pfPj === 'PF'
                    ? $this->faker->numerify('###########')
                    : $this->faker->numerify('##############'))
                : null,

            'pf_pj' => $pfPj,

            'nome' => $pfPj === 'PF'
                ? $this->faker->name()
                : $this->faker->company(),

            // Flags (default = false, states ligam)
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,

            // Relacionamentos
            'grupo_empresarial_id' => GrupoEmpresarial::query()->inRandomOrder()->value('id'),
            'classificacao_id' => Classificacao::query()->inRandomOrder()->value('id'),
            'regiao_id' => Regiao::query()->inRandomOrder()->value('id'),

            'ativo' => true,
        ];
    }

    /**
     * Pessoa Física
     */
    public function pessoaFisica(): static
    {
        return $this->state(fn () => [
            'pf_pj' => 'PF',
            'cpf_cnpj' => $this->faker->numerify('###########'),
            'nome' => $this->faker->name(),
            'internacional' => false,
            'ruc' => null,
        ]);
    }

    /**
     * Pessoa Jurídica
     */
    public function pessoaJuridica(): static
    {
        return $this->state(fn () => [
            'pf_pj' => 'PJ',
            'cpf_cnpj' => $this->faker->numerify('##############'),
            'nome' => $this->faker->company(),
            'internacional' => false,
            'ruc' => null,
        ]);
    }

    /**
     * Cliente
     */
    public function cliente(): static
    {
        return $this->state(fn () => [
            'cliente' => true,
        ]);
    }

    /**
     * Fornecedor
     */
    public function fornecedor(): static
    {
        return $this->state(fn () => [
            'fornecedor' => true,
        ]);
    }

    /**
     * Motorista (sempre PF)
     */
    public function motorista(): static
    {
        return $this->state(fn () => [
            'motorista' => true,
            'pf_pj' => 'PF',
            'transportadora' => false,
            'posto' => false,
        ]);
    }

    /**
     * Transportadora (sempre PJ)
     */
    public function transportadora(): static
    {
        return $this->state(fn () => [
            'transportadora' => true,
            'pf_pj' => 'PJ',
            'motorista' => false,
        ]);
    }

    /**
     * Posto (sempre PJ)
     */
    public function posto(): static
    {
        return $this->state(fn () => [
            'posto' => true,
            'pf_pj' => 'PJ',
            'motorista' => false,
        ]);
    }

    /**
     * Pessoa Internacional
     */
    public function internacional(): static
    {
        return $this->state(fn () => [
            'internacional' => true,
            'pf_pj' => 'PJ',
            'ruc' => $this->faker->numerify('##########-#'),
            'cpf_cnpj' => null,

            // Flags incompatíveis desligadas
            'cliente' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
        ]);
    }
}
