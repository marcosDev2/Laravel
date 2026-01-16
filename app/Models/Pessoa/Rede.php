<?php

namespace App\Models\Pessoa;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rede extends BaseModel
{
    use SoftDeletes;
    use HasFactory;
    protected $table = 'pessoa.rede';
    protected $guarded = [];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
