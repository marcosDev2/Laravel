<?php

namespace App\Actions\Shared\Pessoa;

use App\Models\Crm\Pessoa;
use App\Repositories\Crm\PessoaRepository;

class ShowPessoaAction
{
    public function __construct(private PessoaRepository $repo) {}

    public function execute(string $uuid): Pessoa
    {
        return $this->repo->findByUuidOrFail($uuid);
    }
}
