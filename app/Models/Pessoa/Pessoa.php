<?php

namespace App\Models\Pessoa;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
    public function pessoaFisica(): HasOne
    {
        return $this->hasOne(PessoaFisica::class, 'pessoa_id');
    }

    public function pessoaJuridica(): HasOne
    {
        return $this->hasOne(PessoaJuridica::class, 'pessoa_id');
    }

    public function pessoaPosto(): HasOne
    {
        return $this->hasOne(PessoaPosto::class, 'pessoa_id');
    }

    public function pessoaTransportadora(): HasOne
    {
        return $this->hasOne(PessoaTransportadora::class, 'pessoa_id');
    }

    public function pessoaMotorista(): HasOne
    {
        return $this->hasOne(PessoaMotorista::class, 'pessoa_id');
    }

    public function pessoaSocio(): HasOne
    {
        return $this->hasOne(PessoaSocio::class, 'pessoa_id');
    }

    public function empresa(): HasOne
    {
        return $this->hasOne(Empresa::class, 'pessoa_id');
    }

    // Relacionamentos 1:N
    public function enderecos(): HasMany
    {
        return $this->hasMany(PessoaEndereco::class, 'pessoa_id');
    }

    public function telefones(): HasMany
    {
        return $this->hasMany(PessoaTelefone::class, 'pessoa_id');
    }

    public function emails(): HasMany
    {
        return $this->hasMany(PessoaEmail::class, 'pessoa_id');
    }

    public function contatos(): HasMany
    {
        return $this->hasMany(PessoaContato::class, 'pessoa_id');
    }

    public function dadosBancarios(): HasMany
    {
        return $this->hasMany(PessoaDadoBancario::class, 'pessoa_id');
    }

    // Sócios (quando é PJ)
    public function socios(): HasMany
    {
        return $this->hasMany(PessoaSocio::class, 'pessoa_juridica_id');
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
