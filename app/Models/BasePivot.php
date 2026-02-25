<?php

namespace App\Models;

use App\Traits\HasSystemLogs;
use App\Traits\UppercaseAttributes;
use Illuminate\Database\Eloquent\Relations\Pivot;

abstract class BasePivot extends Pivot
{
    use HasSystemLogs, UppercaseAttributes;
}
