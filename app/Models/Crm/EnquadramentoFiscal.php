<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Database\Factories\Crm\EnquadramentoFiscalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class EnquadramentoFiscal extends BaseModel
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'crm.enquadramento_fiscal';
    protected $guarded = [];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function newFactory(): EnquadramentoFiscalFactory
    {
        return EnquadramentoFiscalFactory::new();
    }
}
