<?php

namespace App\Actions\Comercial\Pipeline;

use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineContratoPdfService;
use App\Services\Comercial\PipelineContratoSignatarioService;
use DomainException;
use Symfony\Component\HttpFoundation\Response;

class PreviewPipelineContratoPdfAction
{
    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineContratoPdfService $pipelineContratoPdfService,
        private readonly PipelineContratoSignatarioService $pipelineContratoSignatarioService,
    ) {
    }

    public function execute(string $uuid): Response
    {
        $pipeline = $this->repository->findByUuidWithDetailsOrFail($uuid);
        $pipeline->loadMissing([
            'canalOrigem',
            'consultorVenda',
            'pessoa.juridica',
            'pessoa.emails',
            'pessoa.sociosVinculos.pessoaSocio.emails',
            'produtos.produtoServico',
            'produtos.detalhe.tipoFaturamento',
        ]);

        $this->assertCanPreview($pipeline);

        $documento = $this->pipelineContratoPdfService->makeContrato(
            $pipeline,
            $this->pipelineContratoSignatarioService->resolveForPreview($pipeline)
        );

        return response($documento['binary'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('inline; filename="%s"', $documento['filename']),
        ]);
    }

    private function assertCanPreview(object $pipeline): void
    {
        if (!(bool) $pipeline->ativo) {
            throw new DomainException('O preview do contrato so pode ser gerado para pipeline ativa.');
        }

        if ((int) $pipeline->funil !== 5) {
            throw new DomainException('O preview do contrato so pode ser gerado quando a pipeline estiver no funil 5.');
        }
    }
}
