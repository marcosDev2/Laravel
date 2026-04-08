<?php

namespace App\Services\Email\Suppression;

/**
 * Centraliza verificação e registro de supressão de destinatários.
 */
class SuppressionService
{
    /**
     * Verifica se um e-mail está suprimido.
     */
    public function isSuppressed(string $email): bool
    {
        return false;
    }

    /**
     * Filtra a lista de destinatários removendo suprimidos.
     */
    public function filterRecipients(array $recipients): array
    {
        return [];
    }

    /**
     * Registra uma nova supressão.
     */
    public function suppress(string $email, array $context = []): void
    {
    }
}
