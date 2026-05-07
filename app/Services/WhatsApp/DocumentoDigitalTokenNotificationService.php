<?php

namespace App\Services\WhatsApp;

class DocumentoDigitalTokenNotificationService
{
    public function __construct(
        private readonly MetaWebhookService $metaWebhookService,
    ) {
    }

    public function sendCiotConsumptionToken(string $celular, string $token): void
    {
        $overridePhone = (string) config('lancamento.documentos_digitais.consumo_token.test_phone_override', '');
        $phone = preg_replace('/\D/', '', $overridePhone !== '' ? $overridePhone : $celular) ?? '';

        if ($phone === '') {
            throw new \RuntimeException('Telefone do beneficiario nao disponivel para envio do token.');
        }

        // Reutiliza o template de token existente ate existir um template dedicado para consumo CIOT.
        $this->metaWebhookService->post('sendRegisterTokenMotorista', [
            'to' => str_starts_with($phone, '55') ? $phone : '55'.$phone,
            'token' => $token,
        ]);
    }
}
