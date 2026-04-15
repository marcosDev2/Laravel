<?php

namespace App\Actions\Comercial\Pipeline;

use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineEmailPdfService;
use DomainException;
use Symfony\Component\HttpFoundation\Response;

class PreviewPipelineEmailPdfAction
{
    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineEmailPdfService $pipelineEmailPdfService,
    ) {
    }

    public function execute(string $uuid, string $tipo): Response
    {
        $pipeline = $this->repository->findByUuidWithDetailsOrFail($uuid);
        $pipeline->loadMissing([
            'pessoa.juridica',
            'pessoa.emails',
            'pessoa.enderecos.cidade.estado',
            'produtos.produtoServico',
            'produtos.detalhe.tipoFaturamento.dias.planoPagamento',
        ]);

        $this->assertCanPreview($pipeline);

        [$filename, $content] = match ($tipo) {
            'relacao-clientes' => [
                'relacao-clientes-ativos.pdf',
                $this->pipelineEmailPdfService->buildRelacaoClientesPdf(),
            ],
            'apresentacao-comercial' => [
                'apresentacao-comercial-proposta.pdf',
                $this->pipelineEmailPdfService->buildApresentacaoComercialPdf($pipeline),
            ],
            default => throw new DomainException('O tipo de preview informado e invalido.'),
        };

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('inline; filename="%s"', $filename),
        ]);
    }

    private function assertCanPreview(object $pipeline): void
    {
        if (!(bool) $pipeline->ativo) {
            throw new DomainException('O preview do e-mail comercial so pode ser gerado para pipeline ativa.');
        }

        if ((int) $pipeline->funil !== 2) {
            throw new DomainException('O preview do e-mail comercial so pode ser gerado quando a pipeline estiver no funil 2.');
        }
    }
}
