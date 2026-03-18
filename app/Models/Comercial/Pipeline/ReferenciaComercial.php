<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ReferenciaComercial extends BaseModel
{
    protected $table = 'comercial.referencias_comerciais';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'analise_credito_uuid',
        'empresa',
        'nome',
        'telefone',
        'funcao',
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

    public function analiseCredito(): BelongsTo
    {
        return $this->belongsTo(AnaliseCredito::class, 'analise_credito_uuid', 'uuid');
    }
}
