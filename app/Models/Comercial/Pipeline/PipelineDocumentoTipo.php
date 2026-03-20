<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PipelineDocumentoTipo extends BaseModel
{
    use SoftDeletes;

    protected $table = 'comercial.pipeline_documento_tipo';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'nome',
        'somente_transportadora',
        'ordem',
        'ativo',
    ];

    protected $casts = [
        'somente_transportadora' => 'boolean',
        'ordem' => 'integer',
        'ativo' => 'boolean',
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

    public function documentos(): HasMany
    {
        return $this->hasMany(PipelineDocumento::class, 'pipeline_documento_tipo_uuid', 'uuid');
    }
}
