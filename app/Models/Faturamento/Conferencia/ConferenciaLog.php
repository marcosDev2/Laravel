<?php

namespace App\Models\Faturamento\Conferencia;

use App\Models\BaseModel;
use Illuminate\Support\Str;

class ConferenciaLog extends BaseModel
{
    protected $table = 'conferencia_log';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'lancamento_item_uuid',
        'usuario_uuid',
        'acao',
        'mudancas',
    ];

    protected $casts = [
        'mudancas' => 'array',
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
