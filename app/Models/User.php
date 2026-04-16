<?php

namespace App\Models;

use App\Models\Auth\TermsOfUseAcceptance;
use App\Models\Auth\MobileRegisterProfile;
use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\Permissao;
use App\Models\Autorizacao\PermissaoDesign;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\Autorizacao\PessoaJuridicaNegada;
use App\Models\Autorizacao\UsuarioEmpresarialGrupo;
use App\Models\Autorizacao\UsuarioPermissaoDesignNegada;
use App\Models\Autorizacao\UsuarioPermissaoGrupo;
use App\Models\Autorizacao\UsuarioPermissaoNegada;
use App\Models\Crm\Pessoa;
use App\Traits\HasSystemLogs;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasSystemLogs;

    protected $table = 'auth.usuario';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = true;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'pessoa_uuid',
        'cpf',
        'senha',
        'fcm_token',
        'email',
        'nome',
        'ativo',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'senha',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'senha' => 'hashed',
            'ativo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (empty($user->uuid)) {
                $user->uuid = (string) Str::uuid();
            }
        });
    }

    public function getAuthPassword(): string
    {
        return $this->senha ?? '';
    }

    public function getStatusAttribute(): bool
    {
        return (bool) ($this->attributes['ativo'] ?? false);
    }

    public function setStatusAttribute(mixed $value): void
    {
        $this->attributes['ativo'] = $value;
    }

    /**
     * Grupos de permissão atribuídos ao usuário.
     */
    public function gruposPermissao()
    {
        return $this->belongsToMany(
            PermissaoGrupo::class,
            'autorizacao.usuario_permissao_grupo',
            'usuario_uuid',
            'grupo_uuid'
        )->using(UsuarioPermissaoGrupo::class);
    }

    public function pessoa()
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function mobileRegisterProfile()
    {
        return $this->hasOne(MobileRegisterProfile::class, 'user_uuid', 'uuid');
    }

    public function termsOfUseAcceptances()
    {
        return $this->hasMany(TermsOfUseAcceptance::class, 'user_uuid', 'uuid');
    }

    /**
     * Permissões negadas ao usuário.
     */
    public function permissoesNegadas()
    {
        return $this->belongsToMany(
            Permissao::class,
            'autorizacao.usuario_permissao_negada',
            'usuario_uuid',
            'permissao_uuid'
        )->using(UsuarioPermissaoNegada::class);
    }

    /**
     * Permissões de design (através dos grupos).
     */
    public function permissoesDesign()
    {
        return $this->hasManyThrough(
            PermissaoDesign::class,
            PermissaoGrupo::class,
            'uuid',
            'uuid',
            'uuid',
            'uuid'
        )->whereExists(function ($query) {
            $query->selectRaw(1)
                ->from('autorizacao.permissao_grupo_permissao_design')
                ->whereColumn('autorizacao.permissao_grupo_permissao_design.permissao_design_uuid', 'autorizacao.permissao_design.uuid')
                ->whereColumn('autorizacao.permissao_grupo_permissao_design.grupo_uuid', 'autorizacao.permissao_grupo.uuid');
        });
    }

    /**
     * Grupos empresariais do usuário.
     */
    public function gruposEmpresariais()
    {
        return $this->belongsToMany(
            GrupoEmpresarialGrupo::class,
            'autorizacao.usuario_empresarial_grupo',
            'usuario_uuid',
            'grupo_empresarial_uuid'
        )->using(UsuarioEmpresarialGrupo::class);
    }

    /**
     * Pessoas jurídicas negadas ao usuário.
     */
    public function pessoasJuridicasNegadas()
    {
        return $this->hasMany(PessoaJuridicaNegada::class, 'usuario_uuid');
    }

    /**
     * Permissões de design negadas ao usuário.
     */
    public function permissoesDesignNegadas()
    {
        return $this->belongsToMany(
            PermissaoDesign::class,
            'autorizacao.usuario_permissao_design_negada',
            'usuario_uuid',
            'permissao_design_uuid'
        )->using(UsuarioPermissaoDesignNegada::class);
    }
}
