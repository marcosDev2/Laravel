<?php

namespace App\Services\Lancamento;

class IntegrationAuditContext
{
    private ?string $integracaoTokenUuid = null;

    private ?string $lancamentoUuid = null;

    /**
     * @var array<int, array{operation:string,url:?string,payload:array<string,mixed>}>
     */
    private array $integrationRequests = [];

    /**
     * @var array<int, array{operation:string,url:?string,http_status:?int,payload:?array<string,mixed>}>
     */
    private array $integrationResponses = [];

    public function reset(): void
    {
        $this->integracaoTokenUuid = null;
        $this->lancamentoUuid = null;
        $this->integrationRequests = [];
        $this->integrationResponses = [];
    }

    public function setIntegracaoTokenUuid(?string $integracaoTokenUuid): void
    {
        $this->integracaoTokenUuid = $integracaoTokenUuid;
    }

    public function integracaoTokenUuid(): ?string
    {
        return $this->integracaoTokenUuid;
    }

    public function setLancamentoUuid(?string $lancamentoUuid): void
    {
        $this->lancamentoUuid = $lancamentoUuid;
    }

    public function lancamentoUuid(): ?string
    {
        return $this->lancamentoUuid;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function addIntegrationRequest(string $operation, ?string $url, array $payload): void
    {
        $this->integrationRequests[] = [
            'operation' => $operation,
            'url' => $url,
            'payload' => $payload,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public function addIntegrationResponse(string $operation, ?string $url, ?int $httpStatus, ?array $payload): void
    {
        $this->integrationResponses[] = [
            'operation' => $operation,
            'url' => $url,
            'http_status' => $httpStatus,
            'payload' => $payload,
        ];
    }

    /**
     * @return array<int, array{operation:string,url:?string,payload:array<string,mixed>}>
     */
    public function integrationRequests(): array
    {
        return $this->integrationRequests;
    }

    /**
     * @return array<int, array{operation:string,url:?string,http_status:?int,payload:?array<string,mixed>}>
     */
    public function integrationResponses(): array
    {
        return $this->integrationResponses;
    }

    public function protocoloExterno(): ?string
    {
        foreach (array_reverse($this->integrationResponses) as $response) {
            $payload = $response['payload'];

            if (! is_array($payload)) {
                continue;
            }

            foreach (['Protocolo', 'protocolo', 'NumeroProtocolo', 'numeroProtocolo'] as $key) {
                $value = $payload[$key] ?? null;

                if (is_string($value) && trim($value) !== '') {
                    return trim($value);
                }
            }
        }

        return null;
    }
}
