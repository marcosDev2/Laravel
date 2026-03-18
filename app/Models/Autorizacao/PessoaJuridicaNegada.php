<?php

namespace App\Models\Autorizacao;

use App\Models\BaseModel;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Support\Str;

class PessoaJuridicaNegada extends BaseModel
{
    protected $table = 'autorizacao.pessoa_juridica_negada';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    protected $fillable = [
        'pessoa_uuid',
        'usuario_uuid',
    ];


    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_uuid');
    }

    public function pessoa()
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }
}
