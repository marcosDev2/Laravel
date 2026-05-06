<?php

namespace App\Models\Lancamento;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class LancamentoAnexo extends BaseModel
{
    protected $table = 'lancamento.lancamento_anexos';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'parcelamento_serial',
        'data_anexo',
        'usuario_anexo',
        'anexo',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function lancamento(): BelongsTo
    {
        return $this->belongsTo(Lancamento::class, 'parcelamento_serial', 'numero_doc');
    }
}
