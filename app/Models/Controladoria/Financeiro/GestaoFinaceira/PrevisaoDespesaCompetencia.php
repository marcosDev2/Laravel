<?php

namespace App\Models\Controladoria\Financeiro\GestaoFinaceira;

use App\Enums\PrevisaoDespesaCompetenciaStatus;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PrevisaoDespesaCompetencia extends BaseModel
{
    protected $table = 'controladoria.previsao_despesa_competencia';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'previsao_despesa_uuid',
        'referencia',
        'data_vencimento',
        'valor_previsto',
        'status',
        'efetivada_em',
        'data_emissao_efetivada',
        'valor_efetivado',
        'financeiro_fatura_uuid',
    ];

    protected $casts = [
        'data_vencimento' => 'date',
        'valor_previsto' => 'float',
        'status' => PrevisaoDespesaCompetenciaStatus::class,
        'efetivada_em' => 'datetime',
        'data_emissao_efetivada' => 'date',
        'valor_efetivado' => 'float',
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

    public function previsao(): BelongsTo
    {
        return $this->belongsTo(PrevisaoDespesa::class, 'previsao_despesa_uuid', 'uuid');
    }

    public function financeiroFatura(): BelongsTo
    {
        return $this->belongsTo(FinanceiroFatura::class, 'financeiro_fatura_uuid', 'uuid');
    }
}
