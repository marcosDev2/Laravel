<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabela de vínculo entre pessoa sócia e pessoa jurídica
 */
class SocioVinculo extends BaseModel
{
    use HasFactory;
    
    protected $table = 'crm.socio_vinculo';
    protected $guarded = [];

    protected $casts = [
        'cota' => 'float',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * A pessoa jurídica que tem este sócio
     */
    public function pessoaJuridica(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_juridica_uuid', 'uuid');
    }

    /**
     * A pessoa que é sócia
     */
    public function pessoaSocio(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_socio_uuid', 'uuid');
    }

    /**
     * Qualificação do sócio (QSA)
     */
    public function qualificacaoSocio(): BelongsTo
    {
        return $this->belongsTo(QualificacaoSocio::class, 'qualificacao_socio_uuid', 'uuid');
    }
}
