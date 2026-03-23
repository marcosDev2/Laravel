<?php

namespace App\Models\Faturamento;

use App\Models\BaseModel;
use Illuminate\Support\Str;

class ParametroFatura extends BaseModel
{
    protected $table = 'parametros_fatura';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'uuid',
        'pessoa_uuid',
        'plano_pagamento_uuid',
        'produto_servicos_uuid',
        'tipo_faturamento_uuid',
        'taxa',
        'ativo',
    ];

    protected $casts = [
        'taxa' => 'decimal:2',
        'ativo' => 'boolean',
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
