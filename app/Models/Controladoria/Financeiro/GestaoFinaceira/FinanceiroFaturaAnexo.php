<?php


use App\Models\BaseModel;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceiroFaturaAnexo extends BaseModel
{
    protected $table = 'controladoria.financeiro_fatura_anexos';

    protected $fillable = [
        'fatura_id',
        'documento',
        'data_anexo',
        'usuario_anexo',
        'anexo',
    ];

    public function fatura(): BelongsTo
    {
        return $this->belongsTo(FinanceiroFatura::class, 'fatura_id');
    }
}
