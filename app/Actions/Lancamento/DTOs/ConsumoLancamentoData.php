<?php

namespace App\Actions\Lancamento\DTOs;

final class ConsumoLancamentoData
{
    public function __construct(
        public readonly string $lancamentoItemUuid,
        public readonly ?float $pesoChegada = null,
        public readonly ?string $usuarioUuid = null,
        public readonly array $arquivos = [],
    ) {}
}
