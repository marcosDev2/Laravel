<?php

namespace App\Models\Protocolo;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DespachoProtocolo extends BaseModel
{
    protected $table = 'protocolo.despacho_protocolo';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'protocolo_uuid',
        'usuario_uuid',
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

    public function protocolo(): BelongsTo
    {
        return $this->belongsTo(Protocolo::class, 'protocolo_uuid', 'uuid');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_uuid', 'uuid');
    }
}
