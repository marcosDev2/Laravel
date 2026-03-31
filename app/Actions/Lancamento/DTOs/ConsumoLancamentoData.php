<?php

namespace App\Actions\Lancamento\DTOs;

final class ConsumoLancamentoData
{
    public function __construct(
        public readonly string $produtoUuid,
        public readonly string $lancamentoUuid,
        public readonly ?string $usuarioUuid = null,
    ) {}
}
