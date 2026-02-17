<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use App\Models\Crm\Banco;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanoDeContasDadosBancarios extends BaseModel
{
    use SoftDeletes;

    protected $table = 'controladoria.plano_de_contas_dados_bancarios';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'plano_de_contas_uuid',
        'banco_uuid',
        'agencia',
        'agencia_digito',
        'conta',
        'conta_digito',
        'data_saldo_inicial',
        'saldo_inicial',
    ];

    protected $casts = [
        'saldo_inicial' => 'decimal:2',
        'data_saldo_inicial' => 'date',
    ];

    public function planoDeContas(): BelongsTo
    {
        return $this->belongsTo(
            PlanoDeContas::class,
            'plano_de_contas_uuid',
            'uuid'
        );
    }

    public function banco(): BelongsTo
    {
        return $this->belongsTo(
            Banco::class,
            'banco_uuid',
            'uuid'
        );
    }
}
