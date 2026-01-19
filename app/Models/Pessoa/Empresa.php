<?php

namespace App\Models\Pessoa;

use Illuminate\Database\Eloquent\Model;
use App\Models\Controladoria\PlanoDeContas;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Empresa extends Model
{
    use SoftDeletes;

    protected $table = 'pessoa.empresa';

    protected $fillable = [
        'pessoa_id',
        'uuid',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Relação com Pessoa (BelongsTo)
     */
    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id');
    }

    /**
     * Relação com Plano de Contas
     */
    public function planosDeContas(): HasMany
    {
        return $this->hasMany(
            PlanoDeContas::class,
            'empresa_id',
            'id'
        );
    }
}
