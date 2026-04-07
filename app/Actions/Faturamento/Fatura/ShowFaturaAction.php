<?php

namespace App\Actions\Faturamento\Fatura;

use App\Actions\Faturamento\Fatura\Concerns\FormatsFatura;
use App\Repositories\Faturamento\FaturaRepository;

class ShowFaturaAction
{
    use FormatsFatura;

    public function __construct(private readonly FaturaRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $fatura = $this->repository->findByUuidOrFail($uuid, [
            'pessoa.juridica',
            'produtoServico',
            'parametroFatura',
            'planoPagamento',
            'tipoFaturamento',
            'itens.lancamento',
            'itens.tipoDocumento',
        ]);

        return $this->formatFatura($fatura, true);
    }
}
