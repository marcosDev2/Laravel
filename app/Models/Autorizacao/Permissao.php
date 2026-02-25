<?php

namespace App\Models\Autorizacao;

use App\Models\BaseModel;
use Illuminate\Support\Str;

class Permissao extends BaseModel
{
    protected $table = 'autorizacao.permissao';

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
        'base',
        'metodo',
        'campo',
    ];


    public function grupos()
    {
        return $this->belongsToMany(
            PermissaoGrupo::class,
            'autorizacao.permissao_grupo_permissao',
            'permissao_uuid',
            'grupo_uuid'
        )->using(PermissaoGrupoPermissao::class);
    }
}
