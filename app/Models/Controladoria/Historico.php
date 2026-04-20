<?php

namespace App\Models\Controladoria;

use App\Enums\HistoricoTipo;
use App\Models\BaseModel;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Crm\Empresa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Historico extends BaseModel
{
    use SoftDeletes;

    protected $table = 'controladoria.historico';

    protected $fillable = [
        'uuid',
        'descricao',
        'tipo',
        'conta_debito_uuid',
        'conta_credito_uuid',
        'created_by',
        'ativo',
    ];

    protected $casts = [
        'created_by' => 'integer',
        'ativo' => 'boolean',
        'tipo' => HistoricoTipo::class,
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function empresa(): BelongsTo
    {
        // legacy: `empresa_id` column removed — use the `empresas()` pivot relation
        throw new \BadMethodCallException('empresa() relation removed; use empresas() pivot relation');
    }

    public function empresas(): BelongsToMany
    {
        return $this->belongsToMany(
            Empresa::class,
            'controladoria.empresa_historico',
            'historico_uuid',
            'empresa_uuid',
            'uuid',
            'uuid'
        )
            ->withPivot(['ativo', 'uuid_pessoa'])
            ->withTimestamps();
    }

    public function contaDebito(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_debito_uuid', 'uuid');
    }

    public function contaCredito(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_credito_uuid', 'uuid');
    }
}
