<?php

namespace App\Actions\Crm\Rede;

use App\Models\Crm\Rede;
use App\Repositories\Crm\Rede\RedeRepository;
use App\Services\Crm\Rede\RedeValidator;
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
