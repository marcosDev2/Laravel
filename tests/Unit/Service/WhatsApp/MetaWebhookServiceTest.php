<?php

namespace Tests\Unit\Service\WhatsApp;

use App\Services\WhatsApp\MetaWebhookService;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetaWebhookServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_send_register_token_motorista_posts_json_with_bearer_token_to_normalized_url(): void
    {
        Carbon::setTestNow('2026-04-14 10:00:00');

        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api/');
        config()->set('services.meta_webhook.jwt_key', 'segredo-meta');
        config()->set('services.meta_webhook.token_ttl_seconds', 86400);
        config()->set('services.meta_webhook.timeout', 15);

        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);

        $response = app(MetaWebhookService::class)->sendRegisterTokenMotorista('5511999999999', 'ABC123');

        $this->assertTrue($response->successful());

        Http::assertSent(function (Request $request): bool {
            $authHeader = $request->header('Authorization')[0] ?? null;
            $contentType = $request->header('Content-Type')[0] ?? null;

            if ($authHeader === null) {
                return false;
            }

            if (!str_starts_with($authHeader, 'Bearer ')) {
                return false;
            }

            $jwt = substr($authHeader, 7);
            $segments = explode('.', $jwt);

            if (count($segments) !== 3) {
                return false;
            }

            $payload = json_decode($this->base64UrlDecode($segments[1]), true);

            return $request->method() === 'POST'
                && $request->url() === 'https://whats.example.com/api/sendRegisterTokenMotorista'
                && $contentType === 'application/json'
                && $request['to'] === '5511999999999'
                && $request['token'] === 'ABC123'
                && ($payload['exp'] ?? null) === Carbon::now()->addDay()->timestamp;
        });
    }

    public function test_mobile_template_methods_use_expected_logical_routes(): void
    {
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/base');
        config()->set('services.meta_webhook.jwt_key', 'segredo-meta');

        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);

        $service = app(MetaWebhookService::class);

        $service->sendMessageApproveUserMotorista('5511888888888');
        $service->sendMessageReproveUserMotorista('5511777777777');

        Http::assertSentCount(2);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://whats.example.com/base/sendMessageApproveUserMotorista'
                && $request->method() === 'POST'
                && $request['to'] === '5511888888888';
        });

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://whats.example.com/base/sendMessageReproveUserMotorista'
                && $request->method() === 'POST'
                && $request['to'] === '5511777777777';
        });
    }

    public function test_send_message_recover_password_posts_expected_payload(): void
    {
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/base');
        config()->set('services.meta_webhook.jwt_key', 'segredo-meta');

        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);

        $response = app(MetaWebhookService::class)->sendMessageRecoverPassword(
            '5511999999999',
            'https://app.example.com/redefinir-senha?token=abc123'
        );

        $this->assertTrue($response->successful());

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://whats.example.com/base/sendMessageRecoverPassword'
                && $request->method() === 'POST'
                && $request['to'] === '5511999999999'
                && $request['link'] === 'https://app.example.com/redefinir-senha?token=abc123';
        });
    }

    public function test_post_throws_when_provider_returns_http_error(): void
    {
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/base');
        config()->set('services.meta_webhook.jwt_key', 'segredo-meta');

        Http::fake([
            '*' => Http::response(['message' => 'unauthorized'], 401),
        ]);

        $this->expectException(RequestException::class);

        app(MetaWebhookService::class)->sendRegisterTokenMotorista('5511999999999', 'ABC123');
    }

    private function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($value, '-_', '+/')) ?: '';
    }
}
