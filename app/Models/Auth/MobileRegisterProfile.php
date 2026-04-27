<?php

namespace App\Models\Auth;

use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MobileRegisterProfile extends Model
{
    protected $table = 'auth.mobile_register_profiles';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = [
        'push_token_updated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_uuid', 'uuid');
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MobileRegisterDocument::class, 'profile_uuid', 'uuid');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(MobileRegisterSubmission::class, 'profile_uuid', 'uuid');
    }
}
