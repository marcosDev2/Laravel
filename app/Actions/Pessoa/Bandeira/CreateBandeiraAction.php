<?php

namespace App\Actions\Pessoa\Bandeira;

use App\Models\Pessoa\Bandeira;
use App\Repositories\Pessoa\Bandeira\BandeiraRepository;
use App\Services\Pessoa\Bandeira\BandeiraValidator;
use Illuminate\Support\Str;

class CreateBandeiraAction
{
    public function __construct(
        private BandeiraRepository $repo,
        private BandeiraValidator $validator
    ) {}

    public function execute(array $data): Bandeira
    {
        return Bandeira::create([
            'uuid' => (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => $data['ativo'] ?? true,
        ]);
    }
}
