<?php

namespace App\Services\Comercial;

use App\Models\Comercial\Pipeline\Pipeline;
use App\Services\Reports\PdfGenerator;
use App\Services\Reports\PdfPageAppender;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class PipelineEmailPdfService
{
    private const APRESENTACAO_POSTO_BASE_FILENAME = 'Apresentação Aproms Posto.pdf';

    private const APRESENTACAO_TRANSPORTADORA_BASE_FILENAME = 'Apresentação Aproms Transportadora.pdf';

    public function __construct(
        private readonly PdfGenerator $pdfGenerator,
        private readonly PdfPageAppender $pdfPageAppender,
    ) {
    }

    /**
     * @return array{filename:string,mime:string,content_base64:string}
     */
    public function makeRelacaoClientesAttachment(bool $includePostos = true, bool $includeTransportadoras = true): array
    {
        return $this->makeAttachment(
            'relacao-clientes-ativos.pdf',
            $this->buildRelacaoClientesPdf($includePostos, $includeTransportadoras)
        );
    }

    /**
     * @return array{filename:string,mime:string,content_base64:string}
     */
    public function makeApresentacaoComercialAttachment(Pipeline $pipeline): array
    {
        return $this->makeAttachment(
            'apresentacao-comercial-proposta.pdf',
            $this->buildApresentacaoComercialPdf($pipeline)
        );
    }

    public function buildRelacaoClientesPdf(bool $includePostos = true, bool $includeTransportadoras = true): string
    {
        $html = View::make('comercial.pipeline-email.relacao-clientes-pdf', [
            'emitido_em' => now(),
            'mostrar_postos' => $includePostos,
            'mostrar_transportadoras' => $includeTransportadoras,
            'postos' => $includePostos ? $this->fetchClientesByTipo('posto') : [],
            'transportadoras' => $includeTransportadoras ? $this->fetchClientesByTipo('transportadora') : [],
        ])->render();

        return $this->pdfGenerator->generate($html);
    }

    /**
     * @return array{incluir_postos:bool,incluir_transportadoras:bool}
     */
    public function resolveRelacaoClientesOptions(array $payload): array
    {
        $includePostos = array_key_exists('relacao_clientes_incluir_postos', $payload)
            ? (bool) $payload['relacao_clientes_incluir_postos']
            : true;
        $includeTransportadoras = array_key_exists('relacao_clientes_incluir_transportadoras', $payload)
            ? (bool) $payload['relacao_clientes_incluir_transportadoras']
            : true;

        if (!$includePostos && !$includeTransportadoras) {
            throw new DomainException('Selecione ao menos um tipo de cliente para a relacao de clientes.');
        }

        return [
            'incluir_postos' => $includePostos,
            'incluir_transportadoras' => $includeTransportadoras,
        ];
    }

    public function buildApresentacaoComercialPdf(Pipeline $pipeline): string
    {
        $html = View::make('comercial.pipeline-email.apresentacao-comercial-pdf', [
            'emitido_em' => now(),
            'pipeline' => $pipeline,
            'apresentacao_base_filename' => $this->resolveApresentacaoBaseFilename($pipeline),
            'cliente_nome' => $this->displayName($pipeline),
            'tipo_cliente' => $this->isTransportadora($pipeline) ? 'Transportadora' : 'Posto',
            'produtos' => $this->propostaProdutos($pipeline),
            'observacoes' => $this->propostaObservacoes($pipeline),
        ])->render();

        return $this->pdfPageAppender->appendPage(
            $this->resolveApresentacaoBasePath($pipeline),
            $this->pdfGenerator->generate($html)
        );
    }

    /**
     * @return array<int, array{nome:string,cnpj:string,cidade:string,estado:string}>
     */
    private function fetchClientesByTipo(string $tipo): array
    {
        return DB::table('crm.pessoa as pessoa')
            ->leftJoin('crm.endereco as endereco', function ($join): void {
                $join->on('endereco.pessoa_uuid', '=', 'pessoa.uuid')
                    ->where('endereco.principal', true)
                    ->where('endereco.ativo', true)
                    ->whereNull('endereco.deleted_at');
            })
            ->leftJoin('cidades as cidade', 'cidade.uuid', '=', 'endereco.cidade_uuid')
            ->leftJoin('estados as estado', 'estado.id', '=', 'cidade.estado_id')
            ->where('pessoa.ativo', true)
            ->whereNull('pessoa.deleted_at')
            ->where("pessoa.{$tipo}", true)
            ->orderBy('pessoa.nome')
            ->get([
                'pessoa.nome',
                'pessoa.cpf_cnpj',
                DB::raw("coalesce(cidade.nome, '-') as cidade"),
                DB::raw("coalesce(estado.uf, '-') as estado"),
            ])
            ->map(static fn ($row): array => [
                'nome' => (string) $row->nome,
                'cnpj' => (string) $row->cpf_cnpj,
                'cidade' => (string) $row->cidade,
                'estado' => (string) $row->estado,
            ])
            ->all();
    }

    /**
     * @return array<int, array{
     *     nome:string,
     *     tipo_faturamento:string,
     *     taxa:string,
     *     taxa_pagamento_agencia:string,
     *     planos_pagamento:string
     * }>
     */
    private function propostaProdutos(Pipeline $pipeline): array
    {
        return collect($pipeline->produtos ?? [])
            ->sortBy(fn ($produto) => $produto->produtoServico?->nome ?? '')
            ->values()
            ->map(function ($produto): array {
                $detalhe = $produto->detalhe;
                $dias = collect($detalhe?->tipoFaturamento?->dias ?? [])
                    ->map(function ($dia): ?string {
                        $planoNome = trim((string) ($dia->planoPagamento?->nome ?? ''));

                        if ($planoNome === '') {
                            return null;
                        }

                        return sprintf('%s (%s dias)', $planoNome, (int) $dia->dias);
                    })
                    ->filter()
                    ->values()
                    ->implode(', ');

                return [
                    'nome' => (string) ($produto->produtoServico?->nome ?? 'Produto sem nome'),
                    'tipo_faturamento' => (string) ($detalhe?->tipoFaturamento?->nome ?? '-'),
                    'taxa' => $this->formatPercentual($detalhe?->taxa),
                    'taxa_pagamento_agencia' => $this->formatPercentual($detalhe?->taxa_pagamento_agencia),
                    'planos_pagamento' => $dias !== '' ? $dias : '-',
                ];
            })
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function propostaObservacoes(Pipeline $pipeline): array
    {
        $observacoes = [
            'Esta pagina foi gerada dinamicamente e complementa a apresentacao comercial base sem alterar o PDF original.',
            'Os dados listados abaixo refletem a configuracao atual da proposta registrada na pipeline no momento do envio.',
            'Os planos de pagamento exibidos seguem o cadastro ativo do tipo de faturamento vinculado a cada produto.',
        ];

        if ($this->isTransportadora($pipeline)) {
            $observacoes[] = 'Para transportadora, a taxa de pagamento de agencia apresentada na tabela segue a configuracao individual de cada produto.';
        } else {
            $observacoes[] = 'Para posto, a taxa de pagamento de agencia so aparece quando houver configuracao especifica no produto da proposta.';
        }

        return $observacoes;
    }

    private function resolveApresentacaoBasePath(Pipeline $pipeline): string
    {
        return base_path($this->resolveApresentacaoBaseFilename($pipeline));
    }

    private function resolveApresentacaoBaseFilename(Pipeline $pipeline): string
    {
        return $this->isTransportadora($pipeline)
            ? self::APRESENTACAO_TRANSPORTADORA_BASE_FILENAME
            : self::APRESENTACAO_POSTO_BASE_FILENAME;
    }

    private function isTransportadora(Pipeline $pipeline): bool
    {
        return (bool) ($pipeline->pessoa?->transportadora ?? false);
    }

    private function formatPercentual(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return number_format((float) $value, 2, ',', '.') . '%';
    }

    private function displayName(Pipeline $pipeline): string
    {
        return (string) ($pipeline->pessoa?->juridica?->nome_fantasia
            ?: $pipeline->pessoa?->nome
            ?: $pipeline->nome_contato
            ?: 'cliente');
    }

    /**
     * @return array{filename:string,mime:string,content_base64:string}
     */
    private function makeAttachment(string $filename, string $binary): array
    {
        return [
            'filename' => $filename,
            'mime' => 'application/pdf',
            'content_base64' => base64_encode($binary),
        ];
    }
}
