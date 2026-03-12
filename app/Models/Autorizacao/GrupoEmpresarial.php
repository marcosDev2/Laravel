<?php

namespace App\Models\Autorizacao;

use App\Models\BaseModel;
use App\Models\Crm\Pessoa;

class GrupoEmpresarial extends BaseModel
{
    protected $table = 'autorizacao.grupo_empresarial';

    protected $primaryKey = 'pessoa_uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'pessoa_uuid',
        'grupo_empresarial_uuid',
    ];


    public function grupoEmpresarialGrupo()
    {
        return $this->belongsTo(GrupoEmpresarialGrupo::class, 'grupo_empresarial_uuid');
    }

    public function pessoa()
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }
}
