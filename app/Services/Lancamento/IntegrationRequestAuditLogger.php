<?php

namespace App\Services\Lancamento;

use App\Models\Logs\SystemLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class IntegrationRequestAuditLogger
{
    private const SENSITIVE_FIELDS = [
        'password',
        'senha',
        'access_token',
        'refresh_token',
        'token',
        'authorization',
    ];

    public function logRequestEntry(
        Request $request,
        string $produtoCodigo,
        string $ability,
        ?User $user = null,
    ): void {
        $authMode = 'none';

        if ($user instanceof User) {
            $authMode = 'sanctum_user';
        } elseif ($request->bearerToken()) {
            $authMode = 'bearer_token';
        }

        $payload = [
            'http_method' => $request->method(),
            'path' => $request->path(),
            'produto_codigo_esperado' => $produtoCodigo,
            'ability_esperada' => $ability,
            'query_params' => $this->maskSensitiveData($request->query()),
            'body' => $this->maskSensitiveData($request->all()),
            'content_type' => $request->header('Content-Type'),
            'has_bearer_token' => $request->bearerToken() !== null,
            'auth_mode_detectado' => $authMode,
        ];

        try {
            SystemLog::query()->create([
                'model' => 'App\\Http\\Middleware\\IntegracaoAcessoAuthenticate',
                'table_name' => 'lancamento.integracao_request',
                'row_uuid' => (string) Str::uuid(),
                'operation' => 'request_entry',
                'user_id' => $user?->uuid,
                'user_name' => $user?->nome ?? $user?->name,
                'route' => $request->path(),
                'route_name' => $request->route()?->getName(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'old_values' => null,
                'new_values' => $payload,
            ]);
        } catch (\Throwable $e) {
            Log::warning('integration.request_entry_log_failed', [
                'message' => $e->getMessage(),
                'path' => $request->path(),
                'produto_codigo' => $produtoCodigo,
            ]);
        }
    }

    private function maskSensitiveData(mixed $payload): mixed
    {
        if (! is_array($payload)) {
            return $payload;
        }

        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $payload[$key] = $this->maskSensitiveData($value);
                continue;
            }

            if (in_array(strtolower((string) $key), self::SENSITIVE_FIELDS, true)) {
                $payload[$key] = '[REDACTED]';
            }
        }

        return $payload;
    }
}
