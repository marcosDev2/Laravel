<?php

namespace App\Models\Autorizacao;

use App\Models\BasePivot;
use App\Models\User;
use Illuminate\Support\Str;

class UsuarioPermissaoDesignNegada extends BasePivot
{
    protected $table = 'autorizacao.usuario_permissao_design_negada';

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
        'permissao_design_uuid',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_uuid');
    }

    public function permissaoDesign()
    {
        return $this->belongsTo(PermissaoDesign::class, 'permissao_design_uuid');
    }
}
