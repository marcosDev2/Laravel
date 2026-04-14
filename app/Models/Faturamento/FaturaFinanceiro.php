<?php

namespace App\Models\Faturamento;

use App\Models\BaseModel;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FaturaFinanceiro extends BaseModel
{
    protected $table = 'faturamento.fatura_financeiro';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'fatura_uuid',
        'financeiro_fatura_uuid',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function fatura(): BelongsTo
    {
        return $this->belongsTo(Fatura::class, 'fatura_uuid', 'uuid');
    }

    public function financeiroFatura(): BelongsTo
    {
        return $this->belongsTo(FinanceiroFatura::class, 'financeiro_fatura_uuid', 'uuid');
    }
}
