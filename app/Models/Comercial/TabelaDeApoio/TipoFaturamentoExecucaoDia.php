<?php

namespace App\Models\Comercial\TabelaDeApoio;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TipoFaturamentoExecucaoDia extends BaseModel
{
    protected $table = 'comercial.tipo_faturamento_execucao_dias';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'tipo_faturamento_dia_uuid',
        'dias',
    ];

    protected $casts = [
        'dias' => 'integer',
    ];

    public function tipoFaturamentoDia(): BelongsTo
    {
        return $this->belongsTo(TipoFaturamentoDia::class, 'tipo_faturamento_dia_uuid', 'uuid');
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
