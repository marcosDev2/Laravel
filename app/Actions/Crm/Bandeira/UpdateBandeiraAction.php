<?php
namespace App\Actions\Crm\Bandeira;

use App\Models\Crm\Bandeira;
use App\Repositories\Crm\Bandeira\BandeiraRepository;
use App\Services\Crm\Bandeira\BandeiraValidator;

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
