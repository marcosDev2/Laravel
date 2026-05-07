<?php

namespace App\Services\WhatsApp;

class EstornoTokenNotificationService
{
    public function __construct(
        private readonly MetaWebhookService $metaWebhookService,
    ) {
    }

    public function sendCiotEstornoToken(
        string $celular,
        string $posto,
        string $tipoDocumento,
        string $cte,
        float $valor,
        string $token,
    ): void {
        $this->metaWebhookService->post('sendMessageRequestEstorno', [
            'to' => $this->normalizePhone($celular),
            'posto' => $posto,
            'tipo_doc' => $tipoDocumento,
            'cte' => $cte,
            'valor' => $valor,
            'token' => $token,
        ]);
    }

    public function sendCiotEstornoSuccess(string $celular, string $posto, string $cte, float $valor): void
    {
        $this->metaWebhookService->post('sendMessageSuccessEstorno', [
            'to' => $this->normalizePhone($celular),
            'posto' => $posto,
            'cte' => $cte,
            'valor' => $valor,
        ]);
    }

    private function normalizePhone(string $phone): string
    {
        $normalized = preg_replace('/\D/', '', $phone) ?? '';

        if ($normalized === '') {
            throw new \RuntimeException('Telefone do beneficiario nao disponivel para envio do token.');
        }

        return str_starts_with($normalized, '55') ? $normalized : '55'.$normalized;
    }
}
