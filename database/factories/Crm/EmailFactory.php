<?php

namespace Database\Factories\Crm;

use App\Models\Crm\Email;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EmailFactory extends Factory
{
    protected $model = Email::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'pessoa_id' => Pessoa::factory(),
            'tipo' => $this->faker->randomElement(['comercial', 'pessoal', 'financeiro', 'nfe']),
            'email' => $this->faker->unique()->safeEmail(),
            'principal' => false,
            'ativo' => true,
        ];
    }
}
