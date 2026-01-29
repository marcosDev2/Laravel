<?php

namespace App\Models\Controladoria\Financeiro\GestaoFinaceira;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use Illuminate\Support\Str;

class FinanceiroFaturaAnotacao extends BaseModel
{
    protected $table = 'controladoria.financeiro_fatura_anotacoes';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'documento',
        'data_anotacao',
        'usuario_anotacao',
        'anotacao',
        'parcelamento_serial',
    ];

    protected $casts = [
        'data_anotacao' => 'date',
        'parcelamento_serial' => 'integer',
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

    public function fatura(): BelongsTo
    {
        return $this->belongsTo(FinanceiroFatura::class, 'parcelamento_serial', 'parcelamento_serial');
    }
}
