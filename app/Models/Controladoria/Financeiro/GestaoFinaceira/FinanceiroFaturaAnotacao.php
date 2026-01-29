<?php

namespace App\Models\Controladoria\Financeiro\GestaoFinaceira;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;

class FinanceiroFaturaAnotacao extends BaseModel
{
    protected $table = 'controladoria.financeiro_fatura_anotacoes';

    protected $fillable = [
        'fatura_id',
        'documento',
        'data_anotacao',
        'usuario_anotacao',
        'anotacao',
    ];

    protected $casts = [
        'data_anotacao' => 'date',
    ];

    public function fatura(): BelongsTo
    {
        return $this->belongsTo(FinanceiroFatura::class, 'documento', 'documento');
    }
}
