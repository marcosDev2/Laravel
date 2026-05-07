<?php

namespace App\Models\Faturamento;

use App\Enums\OrigemParametroAppConsumo;
use App\Enums\TipoParceiroAppConsumo;
use App\Models\BaseModel;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ParametroAppConsumoLimiteDiarioPessoa extends BaseModel
{
    protected array $uppercaseIgnore = [
        'tipo_parceiro',
        'origem',
    ];

    protected $table = 'faturamento.parametro_app_consumo_limite_diario_pessoa';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'pessoa_uuid',
        'tipo_parceiro',
        'max_consumos_dia',
        'origem',
        'parametro_app_consumo_limite_diario_default_uuid',
        'ativo',
    ];

    protected $casts = [
        'tipo_parceiro' => TipoParceiroAppConsumo::class,
        'max_consumos_dia' => 'integer',
        'origem' => OrigemParametroAppConsumo::class,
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

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function parametroDefault(): BelongsTo
    {
        return $this->belongsTo(ParametroAppConsumoLimiteDiarioDefault::class, 'parametro_app_consumo_limite_diario_default_uuid', 'uuid');
    }
}
