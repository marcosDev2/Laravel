<?php

namespace App\Services\Push;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebasePushService
{
    public function sendToDevice(string $deviceToken, string $title, string $body, array $data = []): Response
    {
        $token = trim($deviceToken);

        if ($token === '') {
            throw new RuntimeException('Token de push não informado.');
        }

        return Http::withToken($this->accessToken())
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout())
            ->post($this->messagesUrl(), [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => $this->normalizeData($data),
                    'android' => [
                        'notification' => [
                            'sound' => 'default',
                            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                        ],
                    ],
                    'apns' => [
                        'payload' => [
                            'aps' => [
                                'sound' => 'default',
                            ],
                        ],
                    ],
                ],
            ])
            ->throw();
    }

    private function accessToken(): string
    {
        $credentials = $this->credentials();
        $cacheKey = sprintf('firebase_push_access_token:%s', sha1($credentials['client_email']));
        $cached = Cache::get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $issuedAt = now()->timestamp;
        $expiresAt = now()->addHour()->timestamp;
        $assertion = $this->buildSignedJwt($credentials, $issuedAt, $expiresAt);

        $response = Http::asForm()
            ->acceptJson()
            ->timeout($this->timeout())
            ->post($credentials['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ])
            ->throw()
            ->json();

        $accessToken = (string) ($response['access_token'] ?? '');

        if ($accessToken === '') {
            throw new RuntimeException('Não foi possível obter access token do Firebase.');
        }

        $ttlSeconds = max(1, ((int) ($response['expires_in'] ?? 3600)) - 60);
        Cache::put($cacheKey, $accessToken, now()->addSeconds($ttlSeconds));

        return $accessToken;
    }

    /**
     * @return array{project_id:string,client_email:string,private_key:string,token_uri:string}
     */
    private function credentials(): array
    {
        $credentialsPath = trim((string) config('services.firebase.credentials_path', ''));
        $rawJson = trim((string) config('services.firebase.service_account_json', ''));

        if ($credentialsPath !== '') {
            if (! is_file($credentialsPath)) {
                throw new RuntimeException('Arquivo de credenciais do Firebase não encontrado.');
            }

            $decoded = json_decode((string) file_get_contents($credentialsPath), true);

            if (is_array($decoded)) {
                return $this->normalizeCredentials($decoded);
            }
        }

        if ($rawJson !== '') {
            $decoded = json_decode($rawJson, true);

            if (is_array($decoded)) {
                return $this->normalizeCredentials($decoded);
            }
        }

        throw new RuntimeException('Credenciais do Firebase não configuradas.');
    }

    /**
     * @param  array<string, mixed>  $credentials
     * @return array{project_id:string,client_email:string,private_key:string,token_uri:string}
     */
    private function normalizeCredentials(array $credentials): array
    {
        $projectId = trim((string) ($credentials['project_id'] ?? config('services.firebase.project_id', '')));
        $clientEmail = trim((string) ($credentials['client_email'] ?? ''));
        $privateKey = str_replace('\n', "\n", trim((string) ($credentials['private_key'] ?? '')));
        $tokenUri = trim((string) ($credentials['token_uri'] ?? config('services.firebase.token_uri', 'https://oauth2.googleapis.com/token')));

        if ($projectId === '' || $clientEmail === '' || $privateKey === '' || $tokenUri === '') {
            throw new RuntimeException('Credenciais do Firebase incompletas.');
        }

        return [
            'project_id' => $projectId,
            'client_email' => $clientEmail,
            'private_key' => $privateKey,
            'token_uri' => $tokenUri,
        ];
    }

    private function buildSignedJwt(array $credentials, int $issuedAt, int $expiresAt): string
    {
        $header = [
            'alg' => 'RS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'iss' => $credentials['client_email'],
            'sub' => $credentials['client_email'],
            'aud' => $credentials['token_uri'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'iat' => $issuedAt,
            'exp' => $expiresAt,
        ];

        $segments = [
            $this->base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR)),
            $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR)),
        ];

        $signingInput = implode('.', $segments);
        $signature = '';
        $result = openssl_sign($signingInput, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);

        if ($result !== true) {
            throw new RuntimeException('Não foi possível assinar o JWT do Firebase.');
        }

        $segments[] = $this->base64UrlEncode($signature);

        return implode('.', $segments);
    }

    private function messagesUrl(): string
    {
        $projectId = trim((string) config('services.firebase.project_id', ''));

        if ($projectId === '') {
            $projectId = $this->credentials()['project_id'];
        }

        return sprintf('https://fcm.googleapis.com/v1/projects/%s/messages:send', $projectId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function normalizeData(array $data): array
    {
        $normalized = [];

        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }

            $normalized[(string) $key] = is_scalar($value)
                ? (string) $value
                : json_encode($value, JSON_THROW_ON_ERROR);
        }

        return $normalized;
    }

    private function timeout(): int
    {
        return max(1, (int) config('services.firebase.timeout', 15));
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
