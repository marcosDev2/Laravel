<?php

// App/Repositories/Pessoa/EmpresaRepository.php
namespace App\Repositories\Pessoa\Empresa;

use Illuminate\Support\Facades\DB;
use DomainException;

class EmpresaRepository
{
    public function getIdByUuid(string $uuid): int
    {
        $empresa = DB::table('pessoa.empresa')
            ->select('id')
            ->where('uuid', $uuid)
            ->first();

        if (!$empresa) {
            throw new DomainException('Empresa não encontrada.');
        }

        return $empresa->id;
    }
}
