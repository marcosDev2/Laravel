<?php

namespace Database\Factories\Pessoa;

use Illuminate\Database\Eloquent\Factories\Factory;
use Str;

class GrupoEmpresarialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'uuid' => Str::uuid(),
            'nome' => $this->faker->unique()->company(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
