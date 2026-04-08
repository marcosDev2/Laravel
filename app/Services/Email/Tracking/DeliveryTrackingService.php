<?php

namespace App\Services\Email\Tracking;

/**
 * Mantém o rastreamento de status e tentativas de entrega.
 */
class DeliveryTrackingService
{
    /**
     * Marca um destinatário como enfileirado.
     */
    public function markQueued(array $context = []): void
    {
    }

    /**
     * Marca um destinatário como enviado.
     */
    public function markSent(array $context = []): void
    {
    }

    /**
     * Marca um destinatário como falho.
     */
    public function markFailed(array $context = []): void
    {
    }

    /**
     * Registra uma nova tentativa de entrega.
     */
    public function registerAttempt(array $context = []): void
    {
    }
}
