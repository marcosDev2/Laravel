<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use App\Models\Crm\Empresa;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmpresaPlanoDeContas extends BaseModel
{
    use SoftDeletes;
    use HasFactory;
    protected $table = 'controladoria.empresa_plano_de_contas';

    protected $fillable = [
        'uuid',
        'empresa_uuid',
        'uuid_pessoa',
        'plano_de_contas_uuid',
        'ativo',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(
            Empresa::class,
            'empresa_uuid',
            'uuid'
        );
    }

    public function planoDeContas(): BelongsTo
    {
        return $this->belongsTo(
            PlanoDeContas::class,
            'plano_de_contas_uuid',
            'uuid'
        );
    }

    public function saldosIniciais(): HasMany
    {
        return $this->hasMany(
            SaldoInicialConta::class,
            'empresa_plano_de_contas_uuid',
            'uuid'
        );
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
