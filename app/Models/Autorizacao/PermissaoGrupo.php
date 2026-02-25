<?php

namespace App\Models\Autorizacao;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PermissaoGrupo extends BaseModel
{
    use SoftDeletes;

    protected $table = 'autorizacao.permissao_grupo';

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
        'grupo_nome',
    ];


    public function permissoes()
    {
        return $this->belongsToMany(
            Permissao::class,
            'autorizacao.permissao_grupo_permissao',
            'grupo_uuid',
            'permissao_uuid'
        )->using(PermissaoGrupoPermissao::class);
    }

    public function permissoesDesign()
    {
        return $this->belongsToMany(
            PermissaoDesign::class,
            'autorizacao.permissao_grupo_permissao_design',
            'grupo_uuid',
            'permissao_design_uuid'
        )->using(PermissaoGrupoPermissaoDesign::class);
    }
}
