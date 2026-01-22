<?php

namespace Database\Factories\Crm;

use App\Models\Crm\Telefone;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TelefoneFactory extends Factory
{
    protected $model = Telefone::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'pessoa_id' => Pessoa::factory(),
            'tipo' => $this->faker->randomElement(['comercial', 'residencial', 'celular', 'whatsapp', 'fax']),
            'telefone' => $this->faker->phoneNumber(),
            'principal' => false,
            'ativo' => true,
        ];
    }
}
