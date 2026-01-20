<?php

namespace Database\Factories\Crm;

use Illuminate\Database\Eloquent\Factories\Factory;
use Str;

class RegiaoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'uuid' => Str::uuid(),
            'nome' => $this->faker->unique()->state() . ' - ' . $this->faker->city(),
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
