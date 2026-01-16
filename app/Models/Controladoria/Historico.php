<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Historico extends BaseModel
{
    use SoftDeletes;

    protected $table = 'controladoria.historico';

    protected $fillable = [
        'uuid',
        'empresa_id',
        'descricao',
        'conta_debito_id',
        'conta_credito_id',
        'created_by',
        'ativo',
    ];

    protected $casts = [
        'created_by' => 'integer',
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Pessoa\Empresa::class, 'empresa_id');
    }

    public function contaDebito(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_debito_id');
    }

    public function contaCredito(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_credito_id');
    }
}
