<?php

namespace App\Models\Comercial\TabelaDeApoio;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PlanoPagamento extends BaseModel
{
    use SoftDeletes;

    protected $table = 'comercial.plano_pagamento';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'ativo',
        'nome',
        'parcela_quantidade',
        'parcela_prazo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'parcela_quantidade' => 'integer',
        'parcela_prazo' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }
}
