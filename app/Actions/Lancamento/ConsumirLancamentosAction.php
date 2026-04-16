<?php

namespace App\Actions\Lancamento;

use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use App\Actions\Lancamento\Factories\ConsumidorLancamentoFactory;
use App\Repositories\Lancamento\LancamentoItemRepository;
use App\Actions\Lancamento\Validators\ValidarConsumoLancamentoPadraoAction;

class ConsumirLancamentosAction
{
    public function __construct(
        private readonly ValidarConsumoLancamentoPadraoAction $validator,
        private readonly ConsumidorLancamentoFactory $factory,
        private readonly LancamentoItemRepository $lancamentoItemRepository,
    ) {}

    public function execute(ConsumoLancamentoData $data): array
    {
        $data = $this->validator->execute($data);

        $item = $this->lancamentoItemRepository->findByUuidOrFail($data->lancamentoItemUuid);

        return $this->factory->make($item->lancamento->produto_uuid)->execute($data);
    }
}
