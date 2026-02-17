<?php

namespace App\Models\Controladoria\TabelaDeApoio;

use App\Enums\HistoricoTipo;
use App\Models\BaseModel;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Historico;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class FinanceiroCategoria extends BaseModel
{
    use HasFactory, SoftDeletes;
    protected $table = 'controladoria.financeiro_categoria';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'tipo',
        'descricao',
        'historico_uuid',
        'ativo',
    ];

    protected $casts = [
        'tipo' => HistoricoTipo::class,
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function faturas(): HasMany
    {
        return $this->hasMany(FinanceiroFatura::class, 'categoria_financeira_uuid', 'uuid');
    }

    public function historico(): BelongsTo
    {
        return $this->belongsTo(Historico::class, 'historico_uuid', 'uuid');
    }
}
