<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TransacaoFunil extends BaseModel
{
    protected $table = 'comercial.transacoes_funil';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'uuid',
        'pipeline_uuid',
        'funil',
        'data',
    ];

    protected $casts = [
        'funil' => 'integer',
        'data' => 'datetime',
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

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class, 'pipeline_uuid', 'uuid');
    }

    public function slaFunil(): BelongsTo
    {
        return $this->belongsTo(PipelineSlaFunil::class, 'funil', 'funil');
    }
}
