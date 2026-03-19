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
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
