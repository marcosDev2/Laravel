<?php
namespace App\Actions\Crm\Rede;

use App\Models\Crm\Rede;
use App\Repositories\Crm\Rede\RedeRepository;
use App\Services\Crm\Rede\RedeValidator;

class UpdateRedeAction
{
    public function __construct(
        private RedeRepository $repo,
        private RedeValidator $validator
    ) {}

    public function execute(string $uuid, array $data): Rede
    {
        $rede = $this->repo->findByUuidOrFail($uuid);

        $this->validator->validarNomeUnico($data['nome'], $rede->id);

        $rede->update([
            'nome' => $data['nome'],
            'ativo' => $data['ativo'],
        ]);

        return $rede->fresh();
    }
}
