<?php

namespace App\Actions\Lancamento\Produtos\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\Repositories\Lancamento\Ciot\CiotRepository;
use App\Services\Lancamento\IntegrationAuditContext;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ShowCiotAction
{
    public function __construct(
        private readonly CiotRepository $repository,
        private readonly IntegrationAuditContext $integrationAuditContext,
    ) {
    }

    /**
     * @return array{data: array<string, mixed>}
     */
    public function execute(string $ciotNumero, CiotAuthContext $context): array
    {
        $ciotNumero = trim($ciotNumero);

        if ($ciotNumero === '') {
            throw new HttpException(404, 'CIOT nao encontrado.');
        }

        $result = $this->repository->findResumoByCiotNumero($ciotNumero, $context->contratanteTransportadoraUuid);

        if ($result === null) {
            throw new HttpException(404, 'CIOT nao encontrado.');
        }

        $this->integrationAuditContext->setLancamentoUuid($result['lancamento_uuid']);

        return [
            'data' => $result,
        ];
    }
}
