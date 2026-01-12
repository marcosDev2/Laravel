<?php

namespace App\Models\Controladoria;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaldoInicialConta extends Model
{
    protected $table = 'controladoria.saldo_inicial_conta';

    protected $fillable = [
        'id_empresa',
        'plano_de_contas_id',
        'saldo',
        'data_referencia',
    ];
    
    protected $casts = [
        'saldo' => 'decimal:2',
        'data_referencia' => 'date',
    ];

    public function planoDeContas(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'plano_de_contas_id');
    }
}