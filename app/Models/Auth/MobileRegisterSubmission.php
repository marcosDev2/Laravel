<?php

namespace App\Models\Auth;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MobileRegisterSubmission extends Model
{
    protected $table = 'auth.mobile_register_submissions';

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

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_uuid', 'uuid');
    }
}
