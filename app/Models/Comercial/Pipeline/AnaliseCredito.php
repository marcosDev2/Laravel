<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class AnaliseCredito extends BaseModel
{
    protected $table = 'comercial.analise_credito';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'pipeline_uuid',
        'analise_financeira',
        'parecer_juridico',
        'analise_risco',
        'analise_contabil',
        'limite_desejado',
        'parecer_analise',
        'observacoes_finais',
    ];

    protected $casts = [
        'limite_desejado' => 'decimal:2',
    ];

    protected array $uppercaseIgnore = [
        'analise_financeira',
        'parecer_juridico',
        'analise_risco',
        'analise_contabil',
        'limite_desejado',
        'observacoes_finais',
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

    public function anexos(): HasMany
    {
        return $this->hasMany(AnaliseCreditoAnexo::class, 'analise_credito_uuid', 'uuid');
    }

    public function referenciasComerciais(): HasMany
    {
        return $this->hasMany(ReferenciaComercial::class, 'analise_credito_uuid', 'uuid');
    }

    public function parecerAltaDirecao(): HasOne
    {
        return $this->hasOne(ParecerAltaDirecao::class, 'analise_credito_uuid', 'uuid');
    }
}
