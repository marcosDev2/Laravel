<?php

namespace App\Services\Crm\EnquadramentoFiscal;

use App\Repositories\Crm\EnquadramentoFiscalRepository;
use DomainException;

class EnquadramentoFiscalValidator
{
    public function __construct(private EnquadramentoFiscalRepository $repo) {}

    public function validarNomeUnico(string $nome, ?int $ignoreId = null): void
    {
        if ($this->repo->existsByNome($nome, $ignoreId)) {
            throw new DomainException("Já existe um enquadramento fiscal com esse nome.");
        }
    }
}
