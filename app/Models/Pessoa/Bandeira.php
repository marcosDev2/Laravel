<?php

namespace App\Models\Pessoa;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bandeira extends Model
{
    use SoftDeletes;
    use HasFactory;
    protected $table = 'pessoa.bandeira';

    // protected $fillable = [
    //     'uuid',
    //     'nome',
    // ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
