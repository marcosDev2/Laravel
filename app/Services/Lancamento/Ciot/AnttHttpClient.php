<?php

namespace App\Services\Lancamento\Ciot;

use App\Exceptions\ExternalIntegrationException;
use App\Services\Lancamento\IntegrationAuditContext;
use App\Services\Lancamento\Ciot\Support\AnttResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AnttHttpClient
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly IntegrationAuditContext $integrationAuditContext,
    ) {
    }

    public function post(string $operation, array $payload): AnttResponse
    {
        $baseUrl = rtrim((string) config('services.antt.base_url'), '/');

        if ($baseUrl === '') {
            throw new HttpException(500, 'Configuracao da ANTT incompleta.');
        }

        $url = $baseUrl.'/'.$operation;
        $this->integrationAuditContext->addIntegrationRequest($operation, $url, $payload);

        try {
            $response = $this->request()
                ->post($url, $payload);
        } catch (ConnectionException $exception) {
            $this->integrationAuditContext->addIntegrationResponse($operation, $url, null, [
                'message' => 'Falha na comunicacao com a ANTT.',
            ]);

            throw new ExternalIntegrationException(
                422,
                'Falha na comunicacao com a ANTT.',
                $operation,
                $payload,
                null,
                null,
                $url,
                $exception,
            );
        }

        $parsed = $this->parseBody((string) $response->body());
        $anttResponse = new AnttResponse($parsed, $response->status());
        $this->integrationAuditContext->addIntegrationResponse($operation, $url, $response->status(), $parsed);

        if ($response->serverError()) {
            throw new ExternalIntegrationException(
                422,
                $anttResponse->messageOr('Falha na comunicacao com a ANTT.'),
                $operation,
                $payload,
                $parsed,
                $response->status(),
                $url,
            );
        }

        return $anttResponse;
    }

    private function request(): PendingRequest
    {
        return $this->http
            ->asForm()
            ->timeout((int) config('services.antt.timeout', 30))
            ->connectTimeout((int) config('services.antt.connect_timeout', 10))
            ->withOptions($this->options());
    }

    /**
     * @return array<string, mixed>
     */
    private function parseBody(string $body): array
    {
        $trimmed = trim($body);

        if ($trimmed === '') {
            return [];
        }

        $decoded = json_decode($trimmed, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        if (str_starts_with($trimmed, '<')) {
            $xml = @simplexml_load_string($trimmed);

            if ($xml !== false) {
                $json = json_encode($xml, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $array = json_decode((string) $json, true);

                if (is_array($array)) {
                    return $array;
                }
            }
        }

        parse_str($trimmed, $parsed);

        if (is_array($parsed) && $parsed !== []) {
            return $parsed;
        }

        return ['raw' => $trimmed];
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        $options = [];
        $certPath = (string) config('services.antt.cert_path', '');
        $keyPath = (string) config('services.antt.key_path', '');

        if ($certPath !== '') {
            $options['cert'] = $certPath;
        }

        if ($keyPath !== '') {
            $options['ssl_key'] = $keyPath;
        }

        $verifySsl = (bool) config('services.antt.verify_ssl', true);
        $caPath = trim((string) config('services.antt.ca_path', ''));
        $options['verify'] = $verifySsl ? ($caPath !== '' ? $caPath : true) : false;

        return $options;
    }
}
