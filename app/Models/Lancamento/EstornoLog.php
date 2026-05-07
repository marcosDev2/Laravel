<?php

namespace App\Models\Lancamento;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EstornoLog extends Model
{
    protected $table = 'lancamento.estorno_logs';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = [
        'contabil' => 'array',
        'lancamento' => 'array',
        'operacao' => 'array',
        'estornado_em' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }
}
