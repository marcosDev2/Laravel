<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CentroDeCusto extends BaseModel
{
    use SoftDeletes;

    protected $table = 'controladoria.centro_de_custo';

    protected $fillable = [
        'uuid',
        'empresa_id',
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

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Pessoa\Empresa::class, 'empresa_id');
    }
}
