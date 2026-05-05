<?php

namespace App\Services\Shared\MobileUploadSession;

class MobileUploadContextHandlerResolver
{
    /**
     * @var array<int, MobileUploadContextHandlerInterface>
     */
    private array $handlers;

    public function __construct(
        PostoLancamentoManualMobileUploadHandler $postoLancamentoManualHandler,
    ) {
        $this->handlers = [
            $postoLancamentoManualHandler,
        ];
    }

    public function resolve(?string $origin): ?MobileUploadContextHandlerInterface
    {
        $origin = trim((string) $origin);

        if ($origin === '') {
            return null;
        }

        foreach ($this->handlers as $handler) {
            if ($handler->origin() === $origin) {
                return $handler;
            }
        }

        return null;
    }
}
