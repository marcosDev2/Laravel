<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SaldoInicialConta extends BaseModel
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'controladoria.saldo_inicial_conta';

    protected $fillable = [
        'empresa_plano_de_contas_id',
        'saldo',
        'data_referencia',
    ];

    protected $casts = [
        'saldo' => 'decimal:2',
        'data_referencia' => 'date',
    ];

    /**
     * Saldo pertence ao vínculo Empresa × Plano
     */
    public function empresaPlanoDeContas(): BelongsTo
    {
        return $this->belongsTo(
            EmpresaPlanoDeContas::class,
            'empresa_plano_de_contas_id'
        );
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
