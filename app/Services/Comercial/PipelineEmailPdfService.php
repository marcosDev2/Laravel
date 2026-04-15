<?php

namespace App\Services\Comercial;

use App\Models\Comercial\Pipeline\Pipeline;
use App\Services\Reports\PdfGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class PipelineEmailPdfService
{
    private const APRESENTACAO_BASE_FILENAME = 'APRESENTAÇÃO COMERCIAL POSTO APROMSNET.pdf';

    public function __construct(
        private readonly PdfGenerator $pdfGenerator,
    ) {
    }

    /**
     * @return array{filename:string,mime:string,content_base64:string}
     */
    public function makeRelacaoClientesAttachment(): array
    {
        return $this->makeAttachment(
            'relacao-clientes-ativos.pdf',
            $this->buildRelacaoClientesPdf()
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

    public function buildRelacaoClientesPdf(): string
    {
        $html = View::make('comercial.pipeline-email.relacao-clientes-pdf', [
            'emitido_em' => now(),
            'postos' => $this->fetchClientesByTipo('posto'),
            'transportadoras' => $this->fetchClientesByTipo('transportadora'),
        ])->render();

        return $this->pdfGenerator->generate($html);
    }

    public function buildApresentacaoComercialPdf(Pipeline $pipeline): string
    {
        $html = View::make('comercial.pipeline-email.apresentacao-comercial-pdf', [
            'emitido_em' => now(),
            'pipeline' => $pipeline,
            'apresentacao_base_filename' => self::APRESENTACAO_BASE_FILENAME,
            'proposta_blocos' => $this->propostaBlocos(),
        ])->render();

        return $this->pdfGenerator->generate($html);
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
     * @return array<int, array{titulo:string,linhas:array<int,string>,observacao:string}>
     */
    private function propostaBlocos(): array
    {
        return [
            [
                'titulo' => 'Proposta Comercial Carta frete Convencional',
                'linhas' => [
                    'Pagamento para o posto 2x por semana (quarta e sexta-feira).',
                    'Taxa de 0,5% (meio por cento) sobre a movimentacao.',
                    'Envio de documentos para a associacao 1x por semana via malote ou correio.',
                ],
                'observacao' => 'Lembramos que nao existem custos para credenciamento, nem mensalidade ou fidelidade. Os unicos custos que o posto tera sao: taxa de 0,5% e custos de envio de correio (se houver).',
            ],
            [
                'titulo' => 'Proposta Comercial Meio de Pagamento eletronico',
                'linhas' => [
                    'Pagamento para o posto 2x por semana (terca e quinta-feira).',
                    'Taxa de 0,6% sobre a movimentacao.',
                    'Envio de documentos para a associacao 1x por semana via malote ou correio.',
                    'Garantimos o pagamento do Meio de Pagamento Eletronico Aproms Net.',
                ],
                'observacao' => 'Lembramos que nao existem custos para credenciamento, nem mensalidade ou fidelidade. Os unicos custos que o posto tera sao: taxa de 0,6% e custos de envio de correio (se houver).',
            ],
        ];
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
