<?php

namespace App\Models\Autorizacao;

use App\Models\BasePivot;
use App\Models\User;
use Illuminate\Support\Str;

class UsuarioPermissaoGrupo extends BasePivot
{
    protected $table = 'autorizacao.usuario_permissao_grupo';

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
        'grupo_uuid',
    ];


    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_uuid');
    }

    public function grupo()
    {
        return $this->belongsTo(PermissaoGrupo::class, 'grupo_uuid');
    }
}
