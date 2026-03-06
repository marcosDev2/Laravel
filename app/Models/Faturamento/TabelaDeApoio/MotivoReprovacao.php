<?php

namespace App\Models\Faturamento\TabelaDeApoio;

use App\Models\BaseModel;
use Illuminate\Support\Str;

class MotivoReprovacao extends BaseModel
{
    protected $table = 'faturamento.motivo_reprovacao';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'descricao',
        'ativo',
    ];

    protected $casts = [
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
