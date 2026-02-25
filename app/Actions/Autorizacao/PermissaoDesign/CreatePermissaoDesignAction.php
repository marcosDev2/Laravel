<?php

namespace App\Actions\Autorizacao\PermissaoDesign;

use App\Models\Autorizacao\PermissaoDesign;

class CreatePermissaoDesignAction
{
    public function execute(array $data): PermissaoDesign
    {
        return PermissaoDesign::create([
            'slug' => mb_strtoupper($data['slug'] ?? ''),
            'descricao' => $data['descricao'] ?? null,
            'modulo' => mb_strtoupper($data['modulo'] ?? null),
        ]);
    }
}
