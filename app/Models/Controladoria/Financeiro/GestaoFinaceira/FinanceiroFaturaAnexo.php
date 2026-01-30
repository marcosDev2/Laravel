<?php

namespace App\Models\Controladoria\Financeiro\GestaoFinaceira;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FinanceiroFaturaAnexo extends BaseModel
{
    protected $table = 'controladoria.financeiro_fatura_anexos';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'documento',
        'nome_original',
        'data_anexo',
        'usuario_anexo',
        'anexo',
        'parcelamento_serial',
    ];

    protected $casts = [
        'parcelamento_serial' => 'integer',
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

    public function fatura(): BelongsTo
    {
        return $this->belongsTo(FinanceiroFatura::class, 'parcelamento_serial', 'parcelamento_serial');
    }
}
