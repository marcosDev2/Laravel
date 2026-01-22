<?php

namespace Database\Factories\Crm;

use Illuminate\Database\Eloquent\Factories\Factory;
use Str;

class QualificacaoSocioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'uuid' => Str::uuid(),
            'codigo' => $this->faker->unique()->numerify('##'),
            'nome' => $this->faker->unique()->jobTitle(),
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
