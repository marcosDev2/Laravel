<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use App\Models\Crm\Empresa;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SaldoInicialConta extends BaseModel
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'controladoria.saldo_inicial_conta';

    protected $fillable = [
        'uuid',
        'empresa_uuid',
        'uuid_pessoa',
        'empresa_plano_de_contas_uuid',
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
            'empresa_plano_de_contas_uuid',
            'uuid'
        );
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(
            Empresa::class,
            'empresa_uuid',
            'uuid'
        );
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
