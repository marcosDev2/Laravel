<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use App\Models\Pessoa\Empresa;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanoDeContas extends BaseModel
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'controladoria.plano_de_contas';

    protected $fillable = [
        'uuid',
        'uuid_empresa',
        'empresa_id',
        'natureza_da_conta',
        'indice',
        'descricao',
        'conta_sintetica',
        'conta_fluxo',
        'conta_bancaria',
        'saldo_inicial',
        'data_saldo_inicial',
        'ativo',
    ];

    public function saldosIniciais(): HasMany
    {
        return $this->hasMany(SaldoInicialConta::class, 'plano_de_contas_id');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
