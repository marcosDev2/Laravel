<?php

namespace App\Models\Comercial;

use App\Models\BaseModel;
use App\Models\Crm\Socio;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SocioDocumento extends BaseModel
{
    use SoftDeletes;

    protected $table = 'comercial.socio_documento';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'socio_pessoa_uuid',
        'tipo',
        'usuario_uuid',
        'pasta',
        'nome_original',
        'disk',
    ];

    protected array $uppercaseIgnore = [
        'tipo',
        'pasta',
        'nome_original',
        'disk',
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

    public function socio(): BelongsTo
    {
        return $this->belongsTo(Socio::class, 'socio_pessoa_uuid', 'pessoa_uuid');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_uuid', 'uuid');
    }
}
