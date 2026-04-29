<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MetaWebhookService
{
    public function sendRegisterTokenMotorista(string $to, string $token): Response
    {
        return $this->post('sendRegisterTokenMotorista', [
            'to' => $to,
            'token' => $token,
        ]);
    }

    public function sendMessageApproveUserMotorista(string $to): Response
    {
        return $this->post('sendMessageApproveUserMotorista', [
            'to' => $to,
        ]);
    }

    public function sendMessageReproveUserMotorista(string $to): Response
    {
        return $this->post('sendMessageReproveUserMotorista', [
            'to' => $to,
        ]);
    }

    public function sendMessageRecoverPassword(string $to, string $link): Response
    {
        return $this->post('sendMessageRecoverPassword', [
            'link' => $link,
            'to' => $to,
        ]);
    }

    public function post(string $route, array $payload): Response
    {
        return Http::withToken($this->generateJwt())
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout())
            ->post($this->buildUrl($route), $payload)
            ->throw();
    }

    private function buildUrl(string $route): string
    {
        $baseUrl = trim((string) config('services.meta_webhook.base_url', ''));
        if ($baseUrl === '') {
            throw new RuntimeException('services.meta_webhook.base_url não configurado.');
        }

        $normalizedRoute = ltrim(trim($route), '/');

        return $normalizedRoute === ''
            ? rtrim($baseUrl, '/')
            : rtrim($baseUrl, '/') . '/' . $normalizedRoute;
    }

    private function generateJwt(): string
    {
        $secret = (string) config('services.meta_webhook.jwt_key', '');
        if ($secret === '') {
            throw new RuntimeException('services.meta_webhook.jwt_key não configurado.');
        }

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'exp' => now()->addSeconds($this->tokenTtlSeconds())->timestamp,
        ];

        $encodedHeader = $this->base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR));
        $encodedPayload = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = hash_hmac('sha256', "{$encodedHeader}.{$encodedPayload}", $secret, true);

        return "{$encodedHeader}.{$encodedPayload}." . $this->base64UrlEncode($signature);
    }

    private function tokenTtlSeconds(): int
    {
        return max(1, (int) config('services.meta_webhook.token_ttl_seconds', 86400));
    }

    private function timeout(): int
    {
        return max(1, (int) config('services.meta_webhook.timeout', 15));
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
