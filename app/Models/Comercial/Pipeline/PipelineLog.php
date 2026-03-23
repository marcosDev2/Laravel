<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PipelineLog extends BaseModel
{
    protected $table = 'comercial.pipeline_log';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'uuid',
        'pipeline_uuid',
        'usuario_uuid',
        'acao',
        'entidade',
        'entidade_uuid',
        'antes',
        'depois',
        'created_at',
    ];

    protected $casts = [
        'antes' => 'array',
        'depois' => 'array',
        'created_at' => 'datetime',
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

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_uuid', 'uuid');
    }
}
