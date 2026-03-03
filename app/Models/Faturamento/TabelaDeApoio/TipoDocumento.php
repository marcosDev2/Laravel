<?php

namespace App\Models\Faturamento\TabelaDeApoio;

use App\Models\BaseModel;
use Illuminate\Support\Str;

class TipoDocumento extends BaseModel
{
    protected $table = 'tipo_documento';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'nome',
        'sigla',
    ];

    public function setSiglaAttribute($value): void
    {
        $this->attributes['sigla'] = strtoupper(trim((string) $value));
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
