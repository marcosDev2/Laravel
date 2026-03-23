<?php

namespace App\Models\Comercial\TabelaDeApoio;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class TipoFaturamento extends BaseModel
{
    use SoftDeletes;

    protected $table = 'comercial.tipo_faturamento';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'ativo',
        'nome',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function dias(): HasMany
    {
        return $this->hasMany(TipoFaturamentoDia::class, 'tipo_faturamento_uuid', 'uuid')
            ->orderBy('dias');
    }

    public function origemDocumentos(): HasMany
    {
        return $this->hasMany(TipoFaturamentoOrigemDocumento::class, 'tipo_faturamento_uuid', 'uuid')
            ->orderBy('nome_origem')
            ->orderBy('tipo_documento_uuid');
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
