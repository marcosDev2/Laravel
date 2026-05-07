<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\Pessoa;

use App\Repositories\Faturamento\ParametroAppConsumoPessoaRepository;

class ShowParametroAppConsumoPessoaAction
{
    public function __construct(private readonly ParametroAppConsumoPessoaRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
