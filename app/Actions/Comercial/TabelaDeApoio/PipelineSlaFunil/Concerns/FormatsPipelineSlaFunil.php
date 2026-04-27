<?php

namespace App\Actions\Comercial\TabelaDeApoio\PipelineSlaFunil\Concerns;

use App\Models\Comercial\Pipeline\PipelineSlaFunil;
use App\Support\Comercial\PipelineFunilCatalog;

trait FormatsPipelineSlaFunil
{
    protected function formatPipelineSlaFunil(?PipelineSlaFunil $pipelineSlaFunil, int $funil): array
    {
        return [
            'uuid' => $pipelineSlaFunil?->uuid,
            'funil' => $funil,
            'funil_titulo' => PipelineFunilCatalog::titulo($funil),
            'dias' => $pipelineSlaFunil?->dias !== null ? (int) $pipelineSlaFunil->dias : null,
            'configurado' => $pipelineSlaFunil !== null,
            'created_at' => $pipelineSlaFunil?->created_at?->toISOString(),
            'updated_at' => $pipelineSlaFunil?->updated_at?->toISOString(),
        ];
    }
}
