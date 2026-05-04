<?php

namespace App\Models\Logs;

use Illuminate\Database\Eloquent\Model;

class SystemLog extends Model
{
    protected $table = 'system_logs';

    protected $fillable = [
        'model',
        'table_name',
        'row_uuid',
        'operation',
        'user_id',
        'user_name',
        'route',
        'route_name',
        'ip',
        'user_agent',
        'old_values',
        'new_values',
    ];
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function getConnectionName(): ?string
    {
        return (string) config('database.audit_connection', 'pgsql_audit');
    }
}
