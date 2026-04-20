<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PipelineContrato extends BaseModel
{
    protected $table = 'comercial.pipeline_contrato';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'pipeline_uuid',
        'envelope_id',
        'status',
        'arquivo_path',
        'assinado_em',
    ];

    protected $casts = [
        'assinado_em' => 'datetime',
    ];

    protected array $uppercaseIgnore = [
        'envelope_id',
        'status',
        'arquivo_path',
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
}
