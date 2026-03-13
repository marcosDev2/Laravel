<?php

namespace App\Models\Autorizacao;

use App\Models\BaseModel;
use App\Models\Crm\Pessoa;
use Illuminate\Support\Str;

class GrupoEmpresarial extends BaseModel
{
    protected $table = 'autorizacao.grupo_empresarial';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    protected $fillable = [
        'uuid',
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
