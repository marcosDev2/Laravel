<?php

namespace App\Actions\Shared\CampoPadrao;

use App\Repositories\Shared\CampoPadraoRepository;
use DomainException;
use Illuminate\Support\Str;

class CreateCampoPadraoAction
{
    public function __construct(private CampoPadraoRepository $repo)
    {
    }

    public function execute(array $data)
    {
        if ($this->repo->first()) {
            throw new DomainException('Campo padrão global já cadastrado.');
        }

        return $this->repo->create([
            'uuid' => (string) Str::uuid(),
            'dados_json_controladoria' => $data['dados_json_controladoria'] ?? null,
            'dados_json_crm' => $data['dados_json_crm'] ?? null,
        ]);
    }
}
