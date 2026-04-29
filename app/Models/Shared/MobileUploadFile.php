<?php

namespace App\Models\Shared;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MobileUploadFile extends Model
{
    protected $table = 'public.mobile_upload_files';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'mobile_upload_session_id',
        'original_name',
        'mime_type',
        'size',
        'path',
        'disk',
        'last_modified',
    ];

    protected $casts = [
        'size' => 'integer',
        'last_modified' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(MobileUploadSession::class, 'mobile_upload_session_id', 'id');
    }
}
