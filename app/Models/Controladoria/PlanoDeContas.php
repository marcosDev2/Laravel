<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use App\Models\Controladoria\EmpresaPlanoDeContas;
use App\Models\Controladoria\PlanoDeContasDadosBancarios;
use App\Models\Crm\Empresa;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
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
        'indice_cosif',
        'indice_contabilidade',
        'descricao',
        'conta_sintetica',
        'conta_fluxo',
        'conta_bancaria',
        'saldo_inicial',
        'data_saldo_inicial',
        'ativo',
    ];

    public function saldosIniciais(): HasManyThrough
    {
        return $this->hasManyThrough(
            SaldoInicialConta::class,
            EmpresaPlanoDeContas::class,
            'plano_de_contas_uuid',
            'empresa_plano_de_contas_uuid',
            'uuid',
            'uuid'
        );
    }

    public function dadosBancarios(): HasMany
    {
        return $this->hasMany(
            PlanoDeContasDadosBancarios::class,
            'plano_de_contas_uuid',
            'uuid'
        );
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
