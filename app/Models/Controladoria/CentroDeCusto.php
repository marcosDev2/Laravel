<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use App\Models\Controladoria\EmpresaCentroDeCusto;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CentroDeCusto extends BaseModel
{
    use SoftDeletes;

    protected $table = 'controladoria.centro_de_custo';

    protected $fillable = [
        'uuid',
        'descricao',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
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

    public function empresaCentroDeCustos(): HasMany
    {
        return $this->hasMany(EmpresaCentroDeCusto::class, 'centro_de_custo_uuid', 'uuid');
    }

}
