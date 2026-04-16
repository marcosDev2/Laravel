<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use App\Support\Comercial\PipelineFunilCatalog;
use Illuminate\Support\Str;

class PipelineSlaFunil extends BaseModel
{
    protected $table = 'comercial.pipeline_sla_funil';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'funil',
        'dias',
    ];

    protected $casts = [
        'funil' => 'integer',
        'dias' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function getFunilTituloAttribute(): string
    {
        return PipelineFunilCatalog::titulo((int) $this->funil);
    }

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }
}
