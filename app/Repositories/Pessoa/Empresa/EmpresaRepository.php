<?php

// App/Repositories/Pessoa/EmpresaRepository.php
namespace App\Repositories\Pessoa\Empresa;

use App\Models\Pessoa\Empresa;
use DomainException;

class EmpresaRepository
{
    public function getByUuid(string $uuid): Empresa
    {
        return Empresa::query()
            ->where('uuid', $uuid)
            ->first()
            ?? throw new DomainException("Empresa não encontrada: {$uuid}");
    }

    public function findByUuid(string $uuid): ?Empresa
    {
        return Empresa::query()
            ->where('uuid', $uuid)
            ->first();
    }

    public function getIdByUuid(string $uuid): int
    {
        return $this->getByUuid($uuid)->id;
    }
}
