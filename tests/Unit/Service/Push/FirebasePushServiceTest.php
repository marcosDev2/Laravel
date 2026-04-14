<?php

namespace Tests\Unit\Service\Push;

use App\Services\Push\FirebasePushService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FirebasePushServiceTest extends TestCase
{
    public function test_send_to_device_requests_google_access_token_and_sends_fcm_message(): void
    {
        Cache::flush();

        config()->set('services.firebase.project_id', 'firebase-mobile-register');
        config()->set('services.firebase.service_account_json', $this->firebaseServiceAccountJson());
        config()->set('services.firebase.token_uri', 'https://oauth2.googleapis.com/token');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
            'https://fcm.googleapis.com/v1/projects/firebase-mobile-register/messages:send' => Http::response([
                'name' => 'projects/firebase-mobile-register/messages/123',
            ], 200),
        ]);

        $response = app(FirebasePushService::class)->sendToDevice(
            'device-token-123',
            'Cadastro aprovado',
            'Seu cadastro foi aprovado.',
            [
                'context' => 'mobile_register',
                'status' => 'A',
            ]
        );

        $this->assertTrue($response->successful());

        Http::assertSentCount(2);
        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://oauth2.googleapis.com/token'
                && $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
                && is_string($request['assertion'])
                && $request['assertion'] !== '';
        });

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://fcm.googleapis.com/v1/projects/firebase-mobile-register/messages:send'
                && $request->hasHeader('Authorization', 'Bearer google-access-token')
                && $request['message']['token'] === 'device-token-123'
                && $request['message']['notification']['title'] === 'Cadastro aprovado'
                && $request['message']['data']['status'] === 'A'
                && $request['message']['android']['notification']['click_action'] === 'FLUTTER_NOTIFICATION_CLICK'
                && $request['message']['apns']['payload']['aps']['sound'] === 'default';
        });
    }

    private function firebaseServiceAccountJson(): string
    {
        $privateKey = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        if ($privateKey === false) {
            throw new \RuntimeException('Falha ao gerar chave privada para teste do Firebase.');
        }

        openssl_pkey_export($privateKey, $exportedKey);

        return json_encode([
            'type' => 'service_account',
            'project_id' => 'firebase-mobile-register',
            'private_key_id' => 'test-key-id',
            'private_key' => $exportedKey,
            'client_email' => 'firebase-mobile-register@test-project.iam.gserviceaccount.com',
            'client_id' => '123456789',
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ], JSON_THROW_ON_ERROR);
    }
}
