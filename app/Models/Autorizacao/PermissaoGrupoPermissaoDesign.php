<?php

namespace App\Models\Autorizacao;

use App\Models\BasePivot;
use Illuminate\Support\Str;

class PermissaoGrupoPermissaoDesign extends BasePivot
{
    protected $table = 'autorizacao.permissao_grupo_permissao_design';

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
        'grupo_uuid',
        'permissao_design_uuid',
    ];

    public function grupo()
    {
        return $this->belongsTo(PermissaoGrupo::class, 'grupo_uuid');
    }

    public function permissaoDesign()
    {
        return $this->belongsTo(PermissaoDesign::class, 'permissao_design_uuid');
    }
}
