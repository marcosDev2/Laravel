<?php

namespace App\Models\Lancamento;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EstornoToken extends Model
{
    protected $table = 'lancamento.estorno_tokens';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = [
        'expires_at' => 'datetime',
        'consumed_at' => 'datetime',
        'invalidated_at' => 'datetime',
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
