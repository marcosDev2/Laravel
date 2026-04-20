<?php

namespace App\Support\Comercial;

class SocioDocumentoTipoCatalog
{
    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            'documento_identificacao' => 'Documento de Identificacao',
            'certidao_casamento' => 'Certidao de Casamento',
            'comprovante_residencia' => 'Comprovante de Residencia',
            'documento_identificacao_conjuge' => 'Documento de Identificacao do Conjuge',
            'declaracao' => 'Declaracao',
            'imposto_renda' => 'Imposto de Renda',
        ];
    }

    public static function exists(string $tipo): bool
    {
        return array_key_exists($tipo, self::all());
    }

    public static function label(string $tipo): ?string
    {
        return self::all()[$tipo] ?? null;
    }
}
