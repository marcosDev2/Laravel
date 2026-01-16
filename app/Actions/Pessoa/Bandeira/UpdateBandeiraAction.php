<?php
namespace App\Actions\Pessoa\Bandeira;

use App\Models\Pessoa\Bandeira;
use App\Repositories\Pessoa\Bandeira\BandeiraRepository;
use App\Services\Pessoa\Bandeira\BandeiraValidator;

class UpdateBandeiraAction
{
    public function __construct(
        private BandeiraRepository $repo,
        private BandeiraValidator $validator
    ) {}

    public function execute(string $uuid, array $data): Bandeira
    {
        $bandeira = $this->repo->findByUuidOrFail($uuid);

        $bandeira->update([
            'nome' => $data['nome'],
            'ativo' => $data['ativo'],
        ]);

        return $bandeira->fresh();
    }
}
