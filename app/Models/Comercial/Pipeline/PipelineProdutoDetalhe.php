<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\PlanoPagamento;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamento;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PipelineProdutoDetalhe extends BaseModel
{
    use SoftDeletes;

    protected $table = 'comercial.pipeline_produto_detalhe';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'pipeline_produto_uuid',
        'plano_pagamento_uuid',
        'tipo_faturamento_uuid',
        'taxa',
    ];

    protected $casts = [
        'taxa' => 'decimal:2',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function pipelineProduto(): BelongsTo
    {
        return $this->belongsTo(PipelineProduto::class, 'pipeline_produto_uuid', 'uuid');
    }

    public function planoPagamento(): BelongsTo
    {
        return $this->belongsTo(PlanoPagamento::class, 'plano_pagamento_uuid', 'uuid');
    }

    public function tipoFaturamento(): BelongsTo
    {
        return $this->belongsTo(TipoFaturamento::class, 'tipo_faturamento_uuid', 'uuid');
    }
}
