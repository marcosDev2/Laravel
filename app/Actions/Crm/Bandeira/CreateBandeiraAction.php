<?php

namespace App\Actions\Crm\Bandeira;

use App\Models\Crm\Bandeira;
use App\Repositories\Crm\Bandeira\BandeiraRepository;
use App\Services\Crm\Bandeira\BandeiraValidator;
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
