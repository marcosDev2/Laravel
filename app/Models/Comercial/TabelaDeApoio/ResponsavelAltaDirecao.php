<?php

namespace App\Models\Comercial\TabelaDeApoio;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ResponsavelAltaDirecao extends BaseModel
{
    use SoftDeletes;

    protected $table = 'comercial.responsavel_alta_direcao';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'nome',
        'ativo',
        'telefone',
        'email',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    protected array $uppercaseIgnore = ['email', 'password', 'anexo'];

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
}
