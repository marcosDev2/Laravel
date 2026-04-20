<?php

namespace App\Models\Auth;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MobileRegisterDocument extends Model
{
    use SoftDeletes;

    protected $table = 'auth.mobile_register_documents';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(MobileRegisterProfile::class, 'profile_uuid', 'uuid');
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(MobileDocumentRequirement::class, 'requirement_uuid', 'uuid');
    }
}
