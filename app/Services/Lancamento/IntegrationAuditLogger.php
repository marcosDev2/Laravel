<?php

namespace App\Services\Lancamento;

use App\Exceptions\ExternalIntegrationException;
use App\Models\Logs\IntegracaoAuditoria;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class IntegrationAuditLogger
{
    public function start(
        Request $request,
        string $produtoCodigo,
        string $ability,
        ?User $user = null,
    ): IntegracaoAuditoria {
        $audit = new IntegracaoAuditoria([
            'uuid' => (string) Str::uuid(),
            'produto_codigo' => strtoupper(trim($produtoCodigo)),
            'ability' => $ability,
            'http_method' => $request->method(),
            'route' => $request->path(),
            'route_name' => $request->route()?->getName(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'auth_mode' => $this->resolveAuthMode($request, $user),
            'bearer_token' => $request->bearerToken(),
            'user_uuid' => $user?->uuid,
            'query_params_json' => $request->query(),
            'request_body_json' => $request->all(),
            'started_at' => now(),
        ]);

        try {
            $audit->save();
        } catch (Throwable $e) {
            Log::warning('integration.audit_start_failed', [
                'message' => $e->getMessage(),
                'path' => $request->path(),
                'produto_codigo' => $produtoCodigo,
            ]);
        }

        return $audit;
    }

    public function finish(
        IntegracaoAuditoria $audit,
        Response $response,
        IntegrationAuditContext $context,
    ): void {
        $body = $this->decodeResponseBody($response);
        $isError = $response->getStatusCode() >= 400;

        $audit->forceFill([
            'integracao_token_uuid' => $context->integracaoTokenUuid() ?? $audit->integracao_token_uuid,
            'lancamento_uuid' => $context->lancamentoUuid() ?? $this->extractLancamentoUuid($body),
            'integration_request_json' => $context->integrationRequests() !== [] ? $context->integrationRequests() : null,
            'integration_response_json' => $context->integrationResponses() !== [] ? $context->integrationResponses() : null,
            'api_response_json' => $body,
            'final_status' => $isError ? 'error' : 'success',
            'http_status' => $response->getStatusCode(),
            'message' => $isError ? $this->extractErrorMessage($body) : $this->extractSuccessMessage($body),
            'exception_class' => $isError ? $this->extractErrorExceptionClass($body) : null,
            'protocolo_externo' => $context->protocoloExterno(),
            'finished_at' => now(),
        ]);

        $this->saveQuietly($audit, 'integration.audit_finish_failed');
    }

    public function fail(
        IntegracaoAuditoria $audit,
        Throwable $exception,
        IntegrationAuditContext $context,
    ): void {
        $audit->forceFill([
            'integracao_token_uuid' => $context->integracaoTokenUuid() ?? $audit->integracao_token_uuid,
            'lancamento_uuid' => $context->lancamentoUuid() ?? $audit->lancamento_uuid,
            'integration_request_json' => $context->integrationRequests() !== [] ? $context->integrationRequests() : null,
            'integration_response_json' => $context->integrationResponses() !== [] ? $context->integrationResponses() : null,
            'api_response_json' => $this->buildErrorResponsePayload($exception),
            'final_status' => 'error',
            'http_status' => $this->resolveHttpStatus($exception),
            'message' => $exception->getMessage(),
            'exception_class' => $exception::class,
            'protocolo_externo' => $this->extractProtocolFromException($exception) ?? $context->protocoloExterno(),
            'finished_at' => now(),
        ]);

        $this->saveQuietly($audit, 'integration.audit_fail_failed');
    }

    public function setIntegracaoTokenUuid(IntegracaoAuditoria $audit, string $integracaoTokenUuid): void
    {
        $audit->forceFill([
            'integracao_token_uuid' => $integracaoTokenUuid,
        ]);

        $this->saveQuietly($audit, 'integration.audit_token_update_failed');
    }

    public function setLancamentoUuid(IntegracaoAuditoria $audit, string $lancamentoUuid): void
    {
        $audit->forceFill([
            'lancamento_uuid' => $lancamentoUuid,
        ]);

        $this->saveQuietly($audit, 'integration.audit_lancamento_update_failed');
    }

    private function resolveAuthMode(Request $request, ?User $user = null): string
    {
        if ($user instanceof User) {
            return 'sanctum_user';
        }

        if ($request->bearerToken()) {
            return 'bearer_token';
        }

        return 'none';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeResponseBody(Response $response): ?array
    {
        $content = trim((string) $response->getContent());

        if ($content === '') {
            return null;
        }

        $decoded = json_decode($content, true);

        return is_array($decoded) ? $decoded : ['raw' => $content];
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    private function extractLancamentoUuid(?array $body): ?string
    {
        $value = data_get($body, 'data.lancamento_uuid');

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    private function extractSuccessMessage(?array $body): string
    {
        $message = data_get($body, 'message');

        if (is_string($message) && trim($message) !== '') {
            return trim($message);
        }

        return 'Request completed successfully.';
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    private function extractErrorMessage(?array $body): string
    {
        $message = data_get($body, 'message');

        if (is_string($message) && trim($message) !== '') {
            return trim($message);
        }

        return 'Request failed.';
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    private function extractErrorExceptionClass(?array $body): ?string
    {
        $exceptionClass = data_get($body, 'exception');

        return is_string($exceptionClass) && trim($exceptionClass) !== ''
            ? trim($exceptionClass)
            : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildErrorResponsePayload(Throwable $exception): ?array
    {
        if ($exception instanceof ExternalIntegrationException) {
            return [
                'message' => $exception->getMessage(),
                'operation' => $exception->operation,
                'integration_http_status' => $exception->integrationHttpStatus,
                'endpoint' => $exception->endpoint,
                'request_payload' => $exception->integrationRequestPayload,
                'response_payload' => $exception->integrationResponsePayload,
            ];
        }

        if ($exception instanceof ValidationException) {
            return [
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ];
        }

        if ($exception instanceof HttpResponseException) {
            $decoded = $this->decodeResponseBody($exception->getResponse());

            return $decoded ?? ['message' => $exception->getMessage()];
        }

        return ['message' => $exception->getMessage()];
    }

    private function resolveHttpStatus(Throwable $exception): int
    {
        if ($exception instanceof ValidationException) {
            return $exception->status;
        }

        if ($exception instanceof HttpResponseException) {
            return $exception->getResponse()->getStatusCode();
        }

        if ($exception instanceof HttpExceptionInterface) {
            return $exception->getStatusCode();
        }

        return 500;
    }

    private function extractProtocolFromException(Throwable $exception): ?string
    {
        if (! $exception instanceof ExternalIntegrationException) {
            return null;
        }

        $payload = $exception->integrationResponsePayload;

        if (! is_array($payload)) {
            return null;
        }

        foreach (['Protocolo', 'protocolo', 'NumeroProtocolo', 'numeroProtocolo'] as $key) {
            $value = $payload[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    private function saveQuietly(IntegracaoAuditoria $audit, string $logKey): void
    {
        try {
            $audit->save();
        } catch (Throwable $e) {
            Log::warning($logKey, [
                'message' => $e->getMessage(),
                'audit_uuid' => $audit->uuid,
            ]);
        }
    }
}
