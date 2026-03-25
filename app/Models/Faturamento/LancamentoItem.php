<?php

namespace App\Models\Faturamento;

use App\Models\BaseModel;
use Illuminate\Support\Str;

class LancamentoItem extends BaseModel
{
    protected $table = 'lancamento.lancamento_item';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'valor',
        'data',
        'peso_chegada',
        'lancamento_beneficiario_status',
        'lancamento_status',
        'saldo_residual',
        'conferido',
        'valor_taxa_posto_transp',
        'valor_taxa_transportadora',
        'cnpj_cpf_beneficiario',
        'token',
        'motivo_reprovacao_uuid',
        'tipo_documento_uuid',
        'complemento_uuid',
        'empresa_uuid',
        'transportadora_uuid',
        'faturado_transportadora',
        'fatura_transportadora_uuid',
        'lancamento_uuid',
        'data_aprovacao',
    ];

    protected $casts = [
        'data' => 'date',
        'peso_chegada' => 'decimal:3',
        'conferido' => 'boolean',
        'faturado_transportadora' => 'boolean',
        'data_aprovacao' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }
}
