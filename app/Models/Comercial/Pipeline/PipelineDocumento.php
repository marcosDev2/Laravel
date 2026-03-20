<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PipelineDocumento extends BaseModel
{
    use SoftDeletes;

    protected $table = 'comercial.pipeline_documento';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'pipeline_uuid',
        'pipeline_documento_tipo_uuid',
        'usuario_uuid',
        'pasta',
        'nome_original',
        'disk',
    ];

    protected array $uppercaseIgnore = [
        'pasta',
        'nome_original',
        'disk',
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

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(PipelineDocumentoTipo::class, 'pipeline_documento_tipo_uuid', 'uuid');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_uuid', 'uuid');
    }
}
