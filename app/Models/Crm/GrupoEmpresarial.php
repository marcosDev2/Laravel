<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GrupoEmpresarial extends BaseModel
{
    use SoftDeletes;
    use HasFactory;
    protected $table = 'crm.grupo_empresarial';
    protected $guarded = [];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function empresas(): HasMany
    {
        return $this->hasMany(Pessoa::class, 'grupo_empresarial_uuid', 'uuid')
            ->where('pf_pj', 'PJ')
            ->where('empresa', true);
    }
}
