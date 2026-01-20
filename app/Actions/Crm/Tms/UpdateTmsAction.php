<?php
namespace App\Actions\Crm\Tms;

use App\Models\Crm\Tms;
use App\Repositories\Crm\Tms\TmsRepository;

class UpdateTmsAction
{
    public function __construct(
        private TmsRepository $repo
    ) {}

    public function execute(string $uuid, array $data): Tms
    {
        $tms = $this->repo->findByUuidOrFail($uuid);

        $tms->update([
            'nome' => $data['nome'],
            'ativo' => $data['ativo'],
        ]);

        return $tms->fresh();
    }
}
