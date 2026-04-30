<?php

namespace App\Models\Logs;

use Illuminate\Database\Eloquent\Model;

class IntegracaoAuditoria extends Model
{
    protected $table = 'integracao_auditorias';

    protected $fillable = [
        'uuid',
        'produto_codigo',
        'ability',
        'http_method',
        'route',
        'route_name',
        'ip',
        'user_agent',
        'auth_mode',
        'bearer_token',
        'integracao_token_uuid',
        'user_uuid',
        'lancamento_uuid',
        'query_params_json',
        'request_body_json',
        'integration_request_json',
        'integration_response_json',
        'api_response_json',
        'final_status',
        'http_status',
        'message',
        'exception_class',
        'protocolo_externo',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'query_params_json' => 'array',
        'request_body_json' => 'array',
        'integration_request_json' => 'array',
        'integration_response_json' => 'array',
        'api_response_json' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function getConnectionName(): ?string
    {
        return (string) config('database.audit_connection', 'pgsql_audit');
    }
}
