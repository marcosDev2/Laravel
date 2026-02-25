<?php

namespace App\Models\Autorizacao;

use App\Models\BaseModel;
use Illuminate\Support\Str;

class PermissaoDesign extends BaseModel
{
    protected $table = 'autorizacao.permissao_design';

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
        'slug',
        'descricao',
        'modulo',
    ];

    public function grupos()
    {
        return $this->belongsToMany(
            PermissaoGrupo::class,
            'autorizacao.permissao_grupo_permissao_design',
            'permissao_design_uuid',
            'grupo_uuid'
        )->using(PermissaoGrupoPermissaoDesign::class);
    }
}
