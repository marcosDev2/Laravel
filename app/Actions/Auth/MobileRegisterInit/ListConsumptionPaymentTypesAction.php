<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Enums\TipoPagamentoConsumo;

class ListConsumptionPaymentTypesAction
{
    public function execute(): array
    {
        return collect(TipoPagamentoConsumo::cases())
            ->map(static fn (TipoPagamentoConsumo $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ])
            ->values()
            ->all();
    }
}
