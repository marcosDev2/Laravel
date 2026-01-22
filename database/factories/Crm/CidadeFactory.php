<?php

namespace Database\Factories\Crm;

use App\Models\Crm\Cidade;
use App\Models\Crm\Estado;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CidadeFactory extends Factory
{
    protected $model = Cidade::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'estado_id' => Estado::factory(),
            'nome' => $this->faker->city(),
            'ibge_cod' => $this->faker->unique()->numberBetween(1000000, 9999999),
            'ativo' => true,
        ];
    }
}
