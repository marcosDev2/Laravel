<?php

namespace App\Models\Lancamento;

class LancamentoProduto
{
    public function __construct(
        public readonly string $uuid,
        public readonly string $nome,
        public readonly bool $ativo,
    ) {}
}
