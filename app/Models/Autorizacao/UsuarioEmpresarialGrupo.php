<?php

namespace App\Models\Autorizacao;

use App\Models\BasePivot;
use App\Models\User;
use Illuminate\Support\Str;

class UsuarioEmpresarialGrupo extends BasePivot
{
    protected $table = 'autorizacao.usuario_empresarial_grupo';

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
        'usuario_uuid',
        'grupo_empresarial_uuid',
    ];


    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_uuid');
    }


    public function grupoEmpresarialGrupo()
    {
        return $this->belongsTo(GrupoEmpresarialGrupo::class, 'grupo_empresarial_uuid');
    }
}
