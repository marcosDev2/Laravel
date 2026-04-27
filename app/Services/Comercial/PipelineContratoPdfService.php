<?php

namespace App\Services\Comercial;

use App\Models\Comercial\Pipeline\Pipeline;
use App\Services\Reports\PdfGenerator;
use Illuminate\Support\Facades\View;

class PipelineContratoPdfService
{
    public function __construct(
        private readonly PdfGenerator $pdfGenerator,
    ) {
    }

    /**
     * @param  array<int, array{name:string,email:string,anchor:string,tipo?:string,cpf_cnpj?:string}>  $signatarios
     * @return array{filename:string,binary:string}
     */
    public function makeContrato(Pipeline $pipeline, array $signatarios): array
    {
        $html = View::make('comercial.pipeline-contrato.contrato-pdf', [
            'emitido_em' => now(),
            'pipeline' => $pipeline,
            'cliente_nome' => $this->displayName($pipeline),
            'signatarios' => $signatarios,
            'produtos' => collect($pipeline->produtos ?? [])
                ->sortBy(fn ($produto) => $produto->produtoServico?->nome ?? '')
                ->values(),
        ])->render();

        return [
            'filename' => sprintf('contrato-pipeline-%s.pdf', $pipeline->uuid),
            'binary' => $this->pdfGenerator->generate($html),
        ];
    }

    private function displayName(Pipeline $pipeline): string
    {
        return (string) ($pipeline->pessoa?->juridica?->nome_fantasia
            ?: $pipeline->pessoa?->nome
            ?: $pipeline->nome_contato
            ?: 'cliente');
    }
}
