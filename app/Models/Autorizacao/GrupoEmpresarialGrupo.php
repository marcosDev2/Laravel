<?php

namespace App\Models\Autorizacao;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class GrupoEmpresarialGrupo extends BaseModel
{
    use SoftDeletes;

    protected $table = 'autorizacao.grupo_empresarial_grupo';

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
        'nome',
        'tipo_pessoa_permitido_uuid',
    ];


    public function empresas()
    {
        return $this->hasMany(GrupoEmpresarial::class, 'grupo_empresarial_uuid');
    }

    public function usuarios()
    {
        return $this->hasMany(UsuarioEmpresarialGrupo::class, 'grupo_empresarial_uuid');
    }

    public function tipoPessoaPermitido()
    {
        return $this->belongsTo(GrupoEmpresarialTipoPessoaPermitido::class, 'tipo_pessoa_permitido_uuid');
    }
}
