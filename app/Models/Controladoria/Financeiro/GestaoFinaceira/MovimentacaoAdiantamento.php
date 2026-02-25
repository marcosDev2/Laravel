<?php

namespace App\Models\Controladoria\Financeiro\GestaoFinaceira;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimentacaoAdiantamento extends BaseModel
{
    protected $table = 'controladoria.movimentacao_adiantamento';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';
    public const UPDATED_AT = null;

    protected $fillable = [
        'uuid',
        'financeiro_fatura_uuid',
        'financeiro_fatura_baixa_uuid',
        'valor',
        'descricao',
        'created_at',
    ];

    protected $casts = [
        'valor' => 'float',
        'created_at' => 'datetime',
    ];

    public function faturaAdiantamento(): BelongsTo
    {
        return $this->belongsTo(FinanceiroFatura::class, 'financeiro_fatura_uuid', 'uuid');
    }

    public function faturaBaixa(): BelongsTo
    {
        return $this->belongsTo(FinanceiroFatura::class, 'financeiro_fatura_baixa_uuid', 'uuid');
    }
}
