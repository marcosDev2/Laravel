<?php

namespace App\Services\Comercial;

use App\Models\Comercial\Pipeline\PipelineLog;
use Illuminate\Support\Facades\Auth;

class PipelineAuditLogger
{
    public function log(
        string $pipelineUuid,
        string $acao,
        string $entidade,
        ?string $entidadeUuid = null,
        ?array $antes = null,
        ?array $depois = null
    ): PipelineLog {
        $authUser = Auth::guard('sanctum')->user()
            ?? Auth::guard('api')->user()
            ?? Auth::user();

        return PipelineLog::query()->create([
            'pipeline_uuid' => $pipelineUuid,
            'usuario_uuid' => $authUser?->uuid,
            'acao' => $acao,
            'entidade' => $entidade,
            'entidade_uuid' => $entidadeUuid,
            'antes' => $antes,
            'depois' => $depois,
            'created_at' => now(),
        ]);
    }
}
