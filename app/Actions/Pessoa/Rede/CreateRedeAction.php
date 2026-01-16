<?php

namespace App\Actions\Pessoa\Rede;

use App\Models\Pessoa\Rede;
use App\Repositories\Pessoa\Rede\RedeRepository;
use App\Services\Pessoa\Rede\RedeValidator;
use Illuminate\Support\Str;

class CreateRedeAction
{
    public function __construct(
        private RedeRepository $repo,
        private RedeValidator $validator
    ) {}

    public function execute(array $data): Rede
    {
        return Rede::create([
            'uuid' => (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => $data['ativo'] ?? true,
        ]);
    }
}
