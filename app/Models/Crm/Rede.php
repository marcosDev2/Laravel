<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rede extends BaseModel
{
    use SoftDeletes;
    use HasFactory;
    protected $table = 'crm.rede';
    protected $guarded = [];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
