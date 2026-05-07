<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\Pessoa;

use App\Repositories\Faturamento\ParametroAppConsumoPessoaRepository;

class DeleteParametroAppConsumoPessoaAction
{
    public function __construct(private readonly ParametroAppConsumoPessoaRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $model = $this->repository->findByUuidOrFail($uuid);

        $this->repository->update($model, [
            'ativo' => false,
        ]);
    }
}
