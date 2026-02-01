<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pessoa extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'pessoa.pessoa';
    protected $guarded = [];

    protected $casts = [
        'internacional' => 'boolean',
        'cliente' => 'boolean',
        'fornecedor' => 'boolean',
        'frota' => 'boolean',
        'motorista' => 'boolean',
        'transportadora' => 'boolean',
        'posto' => 'boolean',
        'prospect' => 'boolean',
        'socio' => 'boolean',
        'empresa' => 'boolean',
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ==================== RELACIONAMENTOS ====================

    // Lookups
    public function grupoEmpresarial(): BelongsTo
    {
        return $this->belongsTo(GrupoEmpresarial::class, 'grupo_empresarial_id');
    }

    public function classificacao(): BelongsTo
    {
        return $this->belongsTo(Classificacao::class, 'classificacao_id');
    }

    public function regiao(): BelongsTo
    {
        return $this->belongsTo(Regiao::class, 'regiao_id');
    }

    // Especializações (1:1)
    public function fisica(): HasOne
    {
        return $this->hasOne(Fisica::class, 'pessoa_id');
    }

    public function juridica(): HasOne
    {
        return $this->hasOne(Juridica::class, 'pessoa_id');
    }

    public function posto(): HasOne
    {
        return $this->hasOne(Posto::class, 'pessoa_id');
    }

    public function transportadora(): HasOne
    {
        return $this->hasOne(Transportadora::class, 'pessoa_id');
    }

    public function motorista(): HasOne
    {
        return $this->hasOne(Motorista::class, 'pessoa_id');
    }

    public function socio(): HasOne
    {
        return $this->hasOne(Socio::class, 'pessoa_id');
    }

    public function empresa(): HasOne
    {
        return $this->hasOne(Empresa::class, 'pessoa_id');
    }

    public function cliente(): HasOne
    {
        return $this->hasOne(Cliente::class, 'pessoa_id');
    }

    public function fornecedor(): HasOne
    {
        return $this->hasOne(Fornecedor::class, 'pessoa_id');
    }

    // Relacionamentos 1:N
    public function enderecos(): HasMany
    {
        return $this->hasMany(Endereco::class, 'pessoa_id');
    }

    public function telefones(): HasMany
    {
        return $this->hasMany(Telefone::class, 'pessoa_id');
    }

    public function emails(): HasMany
    {
        return $this->hasMany(Email::class, 'pessoa_id');
    }

    public function contatos(): HasMany
    {
        return $this->hasMany(Contato::class, 'pessoa_id');
    }

    public function dadosBancarios(): HasMany
    {
        return $this->hasMany(DadoBancario::class, 'pessoa_id');
    }

    // Vínculos de sócios (quando é PJ - retorna os sócios desta PJ)
    public function sociosVinculos(): HasMany
    {
        return $this->hasMany(SocioVinculo::class, 'pessoa_juridica_id');
    }

    // Empresas onde é sócio (quando é sócio - retorna as PJs onde esta pessoa é sócia)
    public function empresasComoSocio(): HasMany
    {
        return $this->hasMany(SocioVinculo::class, 'pessoa_socio_id');
    }

    // ==================== HELPERS ====================

    public function isPessoaFisica(): bool
    {
        return $this->pf_pj === 'PF';
    }

    public function isPessoaJuridica(): bool
    {
        return $this->pf_pj === 'PJ';
    }

    public function getTiposAttribute(): array
    {
        $tipos = [];
        if ($this->cliente)
            $tipos[] = 'cliente';
        if ($this->fornecedor)
            $tipos[] = 'fornecedor';
        if ($this->frota)
            $tipos[] = 'frota';
        if ($this->motorista)
            $tipos[] = 'motorista';
        if ($this->transportadora)
            $tipos[] = 'transportadora';
        if ($this->posto)
            $tipos[] = 'posto';
        if ($this->prospect)
            $tipos[] = 'prospect';
        if ($this->socio)
            $tipos[] = 'socio';
        return $tipos;
    }
}
