<?php

namespace Database\Factories\Crm;

use App\Models\Crm\Estado;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EstadoFactory extends Factory
{
    protected $model = Estado::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'nome' => $this->faker->state(),
            'uf' => $this->faker->unique()->stateAbbr(),
            'ibge_cod' => $this->faker->unique()->numberBetween(10, 99),
            'ativo' => true,
        ];
    }
}
