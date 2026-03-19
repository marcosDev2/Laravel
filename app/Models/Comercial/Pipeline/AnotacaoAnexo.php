<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AnotacaoAnexo extends BaseModel
{
    protected $table = 'comercial.anotacoes_anexo';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'anotacoes_uuid',
        'tipo',
        'referencia_inline',
        'nome_original',
        'disk',
        'pasta',
    ];

    protected array $uppercaseIgnore = [
        'tipo',
        'referencia_inline',
        'nome_original',
        'disk',
        'pasta',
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

    public function anotacao(): BelongsTo
    {
        return $this->belongsTo(Anotacao::class, 'anotacoes_uuid', 'uuid');
    }
}
