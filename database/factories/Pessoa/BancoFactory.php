<?php

namespace Database\Factories\Pessoa;

use Illuminate\Database\Eloquent\Factories\Factory;
use Str;

class BancoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'uuid' => Str::uuid(),
            'codigo' => $this->faker->unique()->numerify('###'),
            'nome' => $this->faker->unique()->company() . ' Bank',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
