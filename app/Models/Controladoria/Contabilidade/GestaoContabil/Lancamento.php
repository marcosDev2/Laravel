<?php

namespace App\Models\Controladoria\Contabilidade\GestaoContabil;

use App\Models\BaseModel;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lancamento extends BaseModel
{
    protected $table = 'controladoria.lancamento';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'empresa_uuid',
        'uuid_pessoa',
        'pessoa_uuid',
        'valor',
        'data_lancamento',
        'documento',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'data_lancamento' => 'date',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_uuid', 'uuid');
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function detalhes(): HasMany
    {
        return $this->hasMany(LancamentoDetalhado::class, 'lancamento_uuid', 'uuid');
    }
}
