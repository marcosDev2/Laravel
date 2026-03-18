<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Anotacao extends BaseModel
{
    protected $table = 'comercial.anotacoes';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'pipeline_uuid',
        'nota',
        'funil',
        'usuario_uuid',
    ];

    protected $casts = [
        'funil' => 'integer',
    ];

    protected array $uppercaseIgnore = ['nota'];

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

    public function anexos(): HasMany
    {
        return $this->hasMany(AnotacaoAnexo::class, 'anotacoes_uuid', 'uuid');
    }
}
