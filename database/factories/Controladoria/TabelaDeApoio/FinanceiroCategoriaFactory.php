<?php

namespace Database\Factories\Controladoria\TabelaDeApoio;

use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class FinanceiroCategoriaFactory extends Factory
{
    protected $model = FinanceiroCategoria::class;

    public function definition(): array
    {
        return [
            'uuid' => Str::uuid(),
            'descricao' => $this->faker->word,
            'tipo' => $this->faker->numberBetween(1, 2),
        ];
    }
}
