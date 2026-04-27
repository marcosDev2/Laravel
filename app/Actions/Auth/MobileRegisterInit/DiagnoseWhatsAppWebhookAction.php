<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Services\WhatsApp\MetaWebhookService;
use Illuminate\Http\Client\RequestException;
use Throwable;

class DiagnoseWhatsAppWebhookAction
{
    public function __construct(
        private readonly MetaWebhookService $service,
    ) {
    }

    public function execute(array $data): array
    {
        $template = $data['template'];
        $destination = '55'.$data['celular'];

        try {
            $response = match ($template) {
                'sendRegisterTokenMotorista' => $this->service->sendRegisterTokenMotorista($destination, $data['token']),
                'sendMessageApproveUserMotorista' => $this->service->sendMessageApproveUserMotorista($destination),
                'sendMessageReproveUserMotorista' => $this->service->sendMessageReproveUserMotorista($destination),
            };

            return [
                'success' => true,
                'template' => $template,
                'to' => $destination,
                'provider_status' => $response->status(),
                'provider_body' => $this->decodeBody($response->body()),
            ];
        } catch (RequestException $exception) {
            return [
                'success' => false,
                'template' => $template,
                'to' => $destination,
                'provider_status' => $exception->response?->status(),
                'provider_body' => $this->decodeBody($exception->response?->body()),
                'error' => $exception->getMessage(),
            ];
        } catch (Throwable $exception) {
            return [
                'success' => false,
                'template' => $template,
                'to' => $destination,
                'provider_status' => null,
                'provider_body' => null,
                'error' => $exception->getMessage(),
            ];
        }
    }

    private function decodeBody(?string $body): mixed
    {
        if ($body === null || $body === '') {
            return null;
        }

        $decoded = json_decode($body, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $body;
    }
}
