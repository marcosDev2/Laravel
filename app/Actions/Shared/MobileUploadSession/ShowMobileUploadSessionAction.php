<?php

namespace App\Actions\Shared\MobileUploadSession;

use App\Models\Shared\MobileUploadSession;
use App\Repositories\Shared\MobileUploadSessionRepository;
use App\Services\Shared\MobileUploadSessionResponseBuilder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ShowMobileUploadSessionAction
{
    public function __construct(
        private readonly MobileUploadSessionRepository $repository,
        private readonly MobileUploadSessionResponseBuilder $responseBuilder,
    ) {
    }

    public function execute(string $sessionId): array
    {
        $session = $this->repository->findBySessionId($sessionId);

        if (!$session instanceof MobileUploadSession) {
            throw new ModelNotFoundException('Sessao de upload mobile nao encontrada.');
        }

        if ($session->isPendingExpired()) {
            $session = $this->repository->markExpired($session);
        }

        return $this->responseBuilder->build($session);
    }
}
