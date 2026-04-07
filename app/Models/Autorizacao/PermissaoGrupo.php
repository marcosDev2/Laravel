<?php

namespace App\Models\Autorizacao;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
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
        'tipo_pessoa_permitido_uuid',
        'nivel_acesso',
    ];

    protected function casts(): array
    {
        return [
            'nivel_acesso' => 'integer',
        ];
    }

    public function tipoPessoaPermitido()
    {
        return $this->belongsTo(GrupoEmpresarialTipoPessoaPermitido::class, 'tipo_pessoa_permitido_uuid');
    }

    public function scopeForContextTipoPessoa(Builder $query, ?string $contextoTipoPessoa): Builder
    {
        if (blank($contextoTipoPessoa)) {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($contextoTipoPessoa): void {
            $subQuery->whereNull('tipo_pessoa_permitido_uuid')
                ->orWhereHas('tipoPessoaPermitido', function (Builder $tipoQuery) use ($contextoTipoPessoa): void {
                    $tipoQuery
                        ->where('tipo', $contextoTipoPessoa)
                        ->where('ativo', true);
                });
        });
    }

    public function scopeForNivelAcesso(Builder $query, ?int $nivelAcessoMaximo): Builder
    {
        if ($nivelAcessoMaximo === null) {
            return $query;
        }

        return $query->where('nivel_acesso', '<=', $nivelAcessoMaximo);
    }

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
