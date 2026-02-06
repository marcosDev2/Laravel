<?php

namespace Database\Factories\Crm;

use Illuminate\Database\Eloquent\Factories\Factory;
use Str;

class EnquadramentoFiscalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'uuid' => Str::uuid(),
            'nome' => $this->faker->unique()->randomElement([
                'Simples Nacional',
                'Lucro Presumido',
                'Lucro Real',
                'MEI',
                'Imune',
                'Isento',
            ]),
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
