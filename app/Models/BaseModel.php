<?php

namespace App\Models;

use App\Traits\UppercaseAttributes;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasSystemLogs;

abstract class BaseModel extends Model
{
    use HasSystemLogs, UppercaseAttributes;
}