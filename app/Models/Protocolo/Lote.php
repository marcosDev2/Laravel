<?php

namespace App\Models\Protocolo;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Lote extends BaseModel
{
    protected $table = 'protocolo.lote';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'codigo',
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

    public function protocolos(): HasMany
    {
        return $this->hasMany(Protocolo::class, 'lote_uuid', 'uuid');
    }
}
