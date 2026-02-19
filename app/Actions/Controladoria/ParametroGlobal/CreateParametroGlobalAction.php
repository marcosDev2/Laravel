<?php

namespace App\Actions\Controladoria\ParametroGlobal;

use DomainException;
use App\Repositories\Controladoria\ParametroGlobalRepository;
use Illuminate\Support\Str;

class CreateParametroGlobalAction
{
    public function __construct(private ParametroGlobalRepository $repo)
    {
    }

    public function execute(array $data)
    {
        if ($this->repo->exists()) {
            throw new DomainException('Ja existe um registro de parametros globais. Utilize atualizacao.');
        }

        return $this->repo->create([
            'uuid' => (string) Str::uuid(),
            'taxa_juros' => $data['taxa_juros'],
            'taxa_multa' => $data['taxa_multa'],
            'tipo_juros' => $data['tipo_juros'],
        ]);
    }
}
