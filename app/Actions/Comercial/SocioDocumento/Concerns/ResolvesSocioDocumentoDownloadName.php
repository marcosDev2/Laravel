<?php

namespace App\Actions\Comercial\SocioDocumento\Concerns;

use App\Models\Comercial\SocioDocumento;

trait ResolvesSocioDocumentoDownloadName
{
    private function resolveDownloadName(SocioDocumento $documento): string
    {
        $name = (string) ($documento->nome_original ?: (basename((string) $documento->pasta) ?: 'documento'));
        $name = str_replace(['/', '\\'], '-', $name);

        return $name === '' ? 'documento' : $name;
    }
}
