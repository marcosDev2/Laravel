<?php

namespace App\Models\Faturamento;

use App\Enums\TipoParceiroAppConsumo;
use App\Models\BaseModel;
use Illuminate\Support\Str;

class ParametroAppConsumoLimiteDiarioDefault extends BaseModel
{
    protected array $uppercaseIgnore = [
        'tipo_parceiro',
    ];

    protected $table = 'faturamento.parametro_app_consumo_limite_diario_default';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'tipo_parceiro',
        'max_consumos_dia',
        'ativo',
    ];

    protected $casts = [
        'tipo_parceiro' => TipoParceiroAppConsumo::class,
        'max_consumos_dia' => 'integer',
        'ativo' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }
}
