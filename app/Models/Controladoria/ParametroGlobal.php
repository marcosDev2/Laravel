<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class ParametroGlobal extends BaseModel
{
    use SoftDeletes;

    protected $table = 'parametros_globais';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'taxa_juros',
        'taxa_multa',
        'tipo_juros',
    ];

    protected $casts = [
        'taxa_juros' => 'decimal:4',
        'taxa_multa' => 'decimal:4',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
