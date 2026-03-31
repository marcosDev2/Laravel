<?php

namespace App\Actions\Lancamento;

use App\Actions\Lancamento\DTOs\LancamentoData;
use App\Actions\Lancamento\Factories\GeradorLancamentoFactory;
use App\Actions\Lancamento\Validators\ValidarLancamentoPadraoAction;

class GerarLancamentosAction
{
    public function __construct(
        private readonly ValidarLancamentoPadraoAction $validator,
        private readonly GeradorLancamentoFactory $factory,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, mixed>  $arquivos
     */
    public function execute(array $data, array $arquivos = []): array
    {
        $data['arquivos'] = $arquivos;
        $data = LancamentoData::fromArray($data);
        $data = $this->validator->execute($data);

        return $this->factory->make($data->produtoUuid)->execute($data);
    }
}
