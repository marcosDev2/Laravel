<?php

namespace App\Actions\Comercial\Pipeline\Concerns;

use App\Models\Comercial\Pipeline\AnaliseCredito;
use App\Models\Comercial\Pipeline\Anotacao;
use App\Models\Comercial\Pipeline\Pipeline;
use App\Models\Comercial\Pipeline\PipelineLog;
use App\Models\Comercial\Pipeline\PipelineProduto;
use App\Models\Comercial\Pipeline\TransacaoFunil;
use Illuminate\Support\Collection;

trait FormatsPipeline
{
    protected function formatPipelineSummary(Pipeline $pipeline): array
    {
        return [
            'uuid' => $pipeline->uuid,
            'nome_contato' => $pipeline->nome_contato,
            'funil' => (int) $pipeline->funil,
            'funil_titulo' => $this->funilTitulo((int) $pipeline->funil),
            'ativo' => (bool) $pipeline->ativo,
            'canal_origem' => $pipeline->canalOrigem ? [
                'uuid' => $pipeline->canalOrigem->uuid,
                'nome' => $pipeline->canalOrigem->nome,
            ] : null,
            'pessoa' => $pipeline->pessoa ? [
                'uuid' => $pipeline->pessoa->uuid,
                'nome' => $pipeline->pessoa->nome,
            ] : null,
            'consultor_venda' => $pipeline->consultorVenda ? [
                'uuid' => $pipeline->consultorVenda->uuid,
                'nome' => $pipeline->consultorVenda->nome,
                'email' => $pipeline->consultorVenda->email,
                'telefone' => $pipeline->consultorVenda->telefone,
            ] : null,
            'total_produtos' => (int) ($pipeline->total_produtos ?? 0),
            'total_anotacoes' => (int) ($pipeline->total_anotacoes ?? 0),
            'created_at' => $pipeline->created_at?->toISOString(),
            'updated_at' => $pipeline->updated_at?->toISOString(),
        ];
    }

    protected function formatPipelineDetail(Pipeline $pipeline): array
    {
        return array_merge(
            $this->formatPipelineSummary($pipeline),
            [
                'produtos' => $pipeline->produtos
                    ->sortBy(fn (PipelineProduto $produto) => $produto->produtoServico?->nome ?? '')
                    ->values()
                    ->map(fn (PipelineProduto $produto) => $this->formatPipelineProduto($produto))
                    ->all(),
                'analise_credito' => $pipeline->analiseCredito
                    ? $this->formatAnaliseCredito($pipeline->analiseCredito)
                    : null,
                'total_transacoes_funil' => (int) ($pipeline->total_transacoes_funil ?? 0),
            ]
        );
    }

    protected function formatPipelineProduto(PipelineProduto $produto): array
    {
        return [
            'uuid' => $produto->uuid,
            'produto_servicos_uuid' => $produto->produto_servicos_uuid,
            'produto_servico' => $produto->produtoServico ? [
                'uuid' => $produto->produtoServico->uuid,
                'nome' => $produto->produtoServico->nome,
            ] : null,
            'detalhe' => $produto->detalhe ? [
                'uuid' => $produto->detalhe->uuid,
                'plano_pagamento_uuid' => $produto->detalhe->plano_pagamento_uuid,
                'plano_pagamento' => $produto->detalhe->planoPagamento?->nome,
                'tipo_faturamento_uuid' => $produto->detalhe->tipo_faturamento_uuid,
                'tipo_faturamento' => $produto->detalhe->tipoFaturamento?->nome,
                'taxa' => $produto->detalhe->taxa !== null ? (string) $produto->detalhe->taxa : null,
            ] : null,
        ];
    }

    protected function formatAnaliseCredito(AnaliseCredito $analiseCredito): array
    {
        $anexosAgrupados = [
            'analise_financeira' => [],
            'parecer_juridico' => [],
            'analise_risco' => [],
        ];

        foreach ($analiseCredito->anexos as $anexo) {
            $grupo = match (true) {
                str_contains($anexo->pasta, 'analise-financeira/') => 'analise_financeira',
                str_contains($anexo->pasta, 'parecer-juridico/') => 'parecer_juridico',
                default => 'analise_risco',
            };

            $anexosAgrupados[$grupo][] = [
                'uuid' => $anexo->uuid,
                'pasta' => $anexo->pasta,
                'created_at' => $anexo->created_at?->toISOString(),
            ];
        }

        return [
            'uuid' => $analiseCredito->uuid,
            'analise_financeira' => $analiseCredito->analise_financeira,
            'parecer_juridico' => $analiseCredito->parecer_juridico,
            'analise_risco' => $analiseCredito->analise_risco,
            'observacoes_finais' => $analiseCredito->observacoes_finais,
            'referencias_comerciais' => $analiseCredito->referenciasComerciais
                ->map(fn ($referencia) => [
                    'uuid' => $referencia->uuid,
                    'empresa' => $referencia->empresa,
                    'nome' => $referencia->nome,
                    'telefone' => $referencia->telefone,
                    'funcao' => $referencia->funcao,
                ])
                ->values()
                ->all(),
            'parecer_alta_direcao' => $analiseCredito->parecerAltaDirecao ? [
                'uuid' => $analiseCredito->parecerAltaDirecao->uuid,
                'parecer' => $analiseCredito->parecerAltaDirecao->parecer,
                'motivo_alterar' => $analiseCredito->parecerAltaDirecao->motivo_alterar,
            ] : null,
            'anexos' => $anexosAgrupados,
            'created_at' => $analiseCredito->created_at?->toISOString(),
            'updated_at' => $analiseCredito->updated_at?->toISOString(),
        ];
    }

    protected function formatAnotacao(Anotacao $anotacao): array
    {
        return [
            'uuid' => $anotacao->uuid,
            'pipeline_uuid' => $anotacao->pipeline_uuid,
            'nota' => $anotacao->nota,
            'funil' => (int) $anotacao->funil,
            'funil_titulo' => $this->funilTitulo((int) $anotacao->funil),
            'usuario_uuid' => $anotacao->usuario_uuid,
            'usuario_nome' => $anotacao->usuario?->nome,
            'anexos' => $anotacao->anexos
                ->map(fn ($anexo) => [
                    'uuid' => $anexo->uuid,
                    'pasta' => $anexo->pasta,
                    'created_at' => $anexo->created_at?->toISOString(),
                ])
                ->values()
                ->all(),
            'created_at' => $anotacao->created_at?->toISOString(),
            'updated_at' => $anotacao->updated_at?->toISOString(),
        ];
    }

    /**
     * @param  Collection<int, TransacaoFunil>  $transacoes
     * @return array<int, array<string, mixed>>
     */
    protected function formatTransacoes(Collection $transacoes): array
    {
        return $transacoes
            ->sortBy('data')
            ->values()
            ->map(fn (TransacaoFunil $transacao) => [
                'uuid' => $transacao->uuid,
                'pipeline_uuid' => $transacao->pipeline_uuid,
                'funil' => (int) $transacao->funil,
                'funil_titulo' => $this->funilTitulo((int) $transacao->funil),
                'data' => $transacao->data?->toISOString(),
            ])
            ->all();
    }

    /**
     * @param  Collection<int, PipelineLog>  $logs
     * @return array<int, array<string, mixed>>
     */
    protected function formatLogs(Collection $logs): array
    {
        return $logs
            ->sortByDesc('created_at')
            ->values()
            ->map(fn (PipelineLog $log) => [
                'uuid' => $log->uuid,
                'pipeline_uuid' => $log->pipeline_uuid,
                'usuario_uuid' => $log->usuario_uuid,
                'usuario_nome' => $log->usuario?->nome,
                'acao' => $log->acao,
                'entidade' => $log->entidade,
                'entidade_uuid' => $log->entidade_uuid,
                'antes' => $log->antes,
                'depois' => $log->depois,
                'created_at' => $log->created_at?->toISOString(),
            ])
            ->all();
    }

    protected function funilTitulo(int $funil): string
    {
        return [
            1 => 'Prospeccao',
            2 => 'Proposta',
            3 => 'Documentacao',
            4 => 'Analise de Credito',
            5 => 'Contrato',
            6 => 'Ativacao',
            7 => 'Treinamento',
            8 => 'Pos Venda',
        ][$funil] ?? 'Desconhecido';
    }
}
