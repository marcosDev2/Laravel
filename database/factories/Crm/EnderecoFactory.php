<?php

namespace Database\Factories\Crm;

use App\Models\Crm\Cidade;
use App\Models\Crm\Endereco;
use App\Models\Crm\Estado;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EnderecoFactory extends Factory
{
    protected $model = Endereco::class;

    public function definition(): array
    {
        $cidade = Cidade::query()->inRandomOrder()->first() ?? Cidade::factory()->create();
        
        return [
            'uuid' => (string) Str::uuid(),
            'pessoa_id' => Pessoa::factory(),
            'tipo' => $this->faker->randomElement(['comercial', 'residencial', 'entrega', 'cobrança']),
            'cep' => $this->faker->numerify('#####-###'),
            'estado_id' => $cidade->estado_id,
            'cidade_id' => $cidade->id,
            'logradouro' => $this->faker->streetName(),
            'numero' => $this->faker->buildingNumber(),
            'complemento' => $this->faker->secondaryAddress(),
            'bairro' => $this->faker->word(),
            'latitude' => $this->faker->latitude(),
            'longitude' => $this->faker->longitude(),
            'principal' => false,
            'ativo' => true,
        ];
    }
}
