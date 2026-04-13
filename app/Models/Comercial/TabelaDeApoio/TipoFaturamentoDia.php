<?php

namespace App\Models\Comercial\TabelaDeApoio;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class TipoFaturamentoDia extends BaseModel
{
    protected $table = 'comercial.tipo_faturamento_dias';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'tipo_faturamento_uuid',
        'plano_pagamento_uuid',
        'dias',
    ];

    protected $casts = [
        'dias' => 'integer',
    ];

    public function tipoFaturamento(): BelongsTo
    {
        return $this->belongsTo(TipoFaturamento::class, 'tipo_faturamento_uuid', 'uuid');
    }

    public function planoPagamento(): BelongsTo
    {
        return $this->belongsTo(PlanoPagamento::class, 'plano_pagamento_uuid', 'uuid');
    }

    public function execucaoDias(): HasMany
    {
        return $this->hasMany(TipoFaturamentoExecucaoDia::class, 'tipo_faturamento_dia_uuid', 'uuid')
            ->orderBy('dias');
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
