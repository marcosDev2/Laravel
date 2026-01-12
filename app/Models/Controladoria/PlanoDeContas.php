<?php

namespace App\Models\Controladoria;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanoDeContas extends Model
{
    protected $table = 'controladoria.plano_de_contas';

    protected $fillable = [
        'uuid_empresa',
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
}
