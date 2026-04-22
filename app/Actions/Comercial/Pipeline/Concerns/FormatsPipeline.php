<?php

namespace App\Actions\Comercial\Pipeline\Concerns;

use App\Models\Comercial\Pipeline\AnaliseCredito;
use App\Models\Comercial\Pipeline\Anotacao;
use App\Models\Comercial\Pipeline\Pipeline;
use App\Models\Comercial\Pipeline\PipelineContratoParticipante;
use App\Models\Comercial\Pipeline\PipelineDocumento;
use App\Models\Comercial\Pipeline\PipelineDocumentoTipo;
use App\Models\Comercial\Pipeline\PipelineLog;
use App\Models\Comercial\Pipeline\PipelineProduto;
use App\Models\Comercial\Pipeline\TransacaoFunil;
use App\Models\Crm\Pessoa;
use App\Models\Crm\SocioVinculo;
use App\Support\Comercial\SocioDocumentoTipoCatalog;
use App\Support\Comercial\PipelineFunilCatalog;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

trait FormatsPipeline
{
    protected function formatPipelineKanbanCard(Pipeline $pipeline): array
    {
        $tipoEmpresa = $this->resolveTipoEmpresa($pipeline);
        $sla = $this->resolvePipelineSla($pipeline);

        return [
            'uuid' => $pipeline->uuid,
            'nome' => $pipeline->pessoa?->nome,
            'cnpj' => $pipeline->pessoa?->cpf_cnpj,
            'tipo_empresa' => $tipoEmpresa,
            'visualizada' => (bool) $pipeline->visualizada,
            'descricao' => $this->formatKanbanDescricao($pipeline),
            'previsao_termino' => $sla['previsao_termino'],
            'sla_dias' => $sla['dias'],
            'status_sla' => $sla['status'],
            'funil' => (int) $pipeline->funil,
            'pronto' => false,
        ];
    }

    protected function formatPipelineSummary(Pipeline $pipeline): array
    {
        $sla = $this->resolvePipelineSla($pipeline);

        return [
            'uuid' => $pipeline->uuid,
            'nome_contato' => $pipeline->nome_contato,
            'funil' => (int) $pipeline->funil,
            'funil_titulo' => $this->funilTitulo((int) $pipeline->funil),
            'ativo' => (bool) $pipeline->ativo,
            'visualizada' => (bool) $pipeline->visualizada,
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
            'sla' => $sla,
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
                'contrato' => $this->formatPipelineContrato($pipeline),
                'produtos' => $pipeline->produtos
                    ->sortBy(fn (PipelineProduto $produto) => $produto->produtoServico?->nome ?? '')
                    ->values()
                    ->map(fn (PipelineProduto $produto) => $this->formatPipelineProduto($produto))
                    ->all(),
                'analise_credito' => $pipeline->analiseCredito
                    ? $this->formatAnaliseCredito($pipeline->analiseCredito)
                    : null,
                'historico' => $this->formatHistorico($pipeline),
                'total_transacoes_funil' => (int) ($pipeline->total_transacoes_funil ?? 0),
            ]
        );
    }

    protected function formatPipelineShowDetail(Pipeline $pipeline): array
    {
        return array_merge(
            $this->formatPipelineSummary($pipeline),
            [
                'sla' => $this->resolvePipelineSla($pipeline, true),
                'contrato' => $this->formatPipelineContrato($pipeline),
                'produtos' => $pipeline->produtos
                    ->sortBy(fn (PipelineProduto $produto) => $produto->produtoServico?->nome ?? '')
                    ->values()
                    ->map(fn (PipelineProduto $produto) => $this->formatPipelineShowProduto($pipeline, $produto))
                    ->all(),
                'documentos' => $this->formatPipelineDocumentos($pipeline),
                'socios' => $this->formatPipelineSocios($pipeline->pessoa),
                'analise_credito' => $pipeline->analiseCredito
                    ? $this->formatAnaliseCredito($pipeline->analiseCredito)
                    : null,
                'historico' => $this->formatHistorico($pipeline),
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
                'tipo_faturamento_uuid' => $produto->detalhe->tipo_faturamento_uuid,
                'tipo_faturamento' => $produto->detalhe->tipoFaturamento?->nome,
                'taxa' => $produto->detalhe->taxa !== null ? (string) $produto->detalhe->taxa : null,
                'taxa_pagamento_agencia' => $produto->detalhe->taxa_pagamento_agencia !== null
                    ? (string) $produto->detalhe->taxa_pagamento_agencia
                    : null,
            ] : null,
        ];
    }

    protected function formatPipelineContrato(Pipeline $pipeline): array
    {
        $contrato = $pipeline->contrato;
        $enderecoPrincipal = collect($pipeline->pessoa?->enderecos ?? [])
            ->first(fn ($endereco) => (bool) ($endereco->principal ?? false) && (bool) ($endereco->ativo ?? false));

        return [
            'status' => $contrato?->status,
            'assinado_em' => $contrato?->assinado_em?->toISOString(),
            'cidade' => $enderecoPrincipal?->cidade?->nome,
            'estado' => $enderecoPrincipal?->cidade?->estado?->uf,
            'participantes' => $this->formatPipelineContratoParticipantes($pipeline),
        ];
    }

    protected function formatPipelineContratoParticipantes(Pipeline $pipeline): array
    {
        $tipoOrder = [
            'REPRESENTANTE_LEGAL' => 0,
            'FIADOR' => 1,
        ];

        return collect($pipeline->contratoParticipantes ?? [])
            ->sortBy(fn (PipelineContratoParticipante $participante): string => sprintf(
                '%02d-%s',
                $tipoOrder[$participante->tipo] ?? 99,
                $participante->nome
            ))
            ->values()
            ->map(fn (PipelineContratoParticipante $participante): array => [
                'uuid' => $participante->uuid,
                'pessoa_uuid' => $participante->pessoa_uuid,
                'tipo' => $participante->tipo,
                'nome' => $participante->nome,
                'cpf_cnpj' => $participante->cpf_cnpj,
                'email' => $participante->email,
            ])
            ->all();
    }

    protected function formatPipelineSocios(?Pessoa $pessoa): array
    {
        if ($pessoa === null) {
            return [];
        }

        $totalDocumentos = count(SocioDocumentoTipoCatalog::all());

        return $pessoa->sociosVinculos
            ->sortBy(fn (SocioVinculo $vinculo) => $vinculo->pessoaSocio?->nome ?? '')
            ->values()
            ->map(function (SocioVinculo $vinculo) use ($totalDocumentos): array {
                $pessoaSocio = $vinculo->pessoaSocio;
                $socio = $pessoaSocio?->relationLoaded('socio')
                    ? $pessoaSocio->getRelation('socio')
                    : null;
                $documentosUpados = $socio?->relationLoaded('documentos')
                    ? $socio->getRelation('documentos')->count()
                    : 0;

                return [
                    'uuid' => $vinculo->uuid,
                    'cota' => $vinculo->cota,
                    'documentos_upados' => sprintf('%d/%d', $documentosUpados, $totalDocumentos),
                    'pessoa' => [
                        'uuid' => $vinculo->pessoaSocio?->uuid,
                        'nome' => $vinculo->pessoaSocio?->nome,
                        'cpf_cnpj' => $vinculo->pessoaSocio?->cpf_cnpj,
                        'pf_pj' => $vinculo->pessoaSocio?->pf_pj,
                    ],
                    'qualificacao' => [
                        'uuid' => $vinculo->qualificacaoSocio?->uuid,
                        'codigo' => $vinculo->qualificacaoSocio?->codigo,
                        'nome' => $vinculo->qualificacaoSocio?->nome,
                    ],
                ];
            })
            ->all();
    }

    protected function formatPipelineShowProduto(Pipeline $pipeline, PipelineProduto $produto): array
    {
        $detalhe = $produto->detalhe;
        $latestLog = $this->resolveLatestProdutoLog($pipeline, $produto);

        return [
            'uuid' => $produto->uuid,
            'nome' => $produto->produtoServico?->nome,
            'taxa' => $detalhe?->taxa !== null ? (float) $detalhe->taxa : null,
            'taxa_pagamento_agencia' => $detalhe?->taxa_pagamento_agencia !== null
                ? (float) $detalhe->taxa_pagamento_agencia
                : null,
            'tipo_faturamento' => $detalhe?->tipoFaturamento?->nome,
            'autor' => $latestLog?->usuario?->nome,
            'data' => $latestLog?->created_at?->toISOString() ?? $produto->created_at?->toISOString(),
        ];
    }

    protected function formatAnaliseCredito(AnaliseCredito $analiseCredito): array
    {
        $anexosAgrupados = [
            'analise_financeira' => [],
            'parecer_juridico' => [],
            'analise_risco' => [],
            'analise_contabil' => [],
        ];

        foreach ($analiseCredito->anexos as $anexo) {
            $grupo = match (true) {
                str_contains($anexo->pasta, 'analise-financeira/') => 'analise_financeira',
                str_contains($anexo->pasta, 'parecer-juridico/') => 'parecer_juridico',
                str_contains($anexo->pasta, 'analise-contabil/') => 'analise_contabil',
                default => 'analise_risco',
            };

            $anexosAgrupados[$grupo][] = $anexo->uuid;
        }

        return [
            'uuid' => $analiseCredito->uuid,
            'analise_financeira' => $analiseCredito->analise_financeira,
            'parecer_juridico' => $analiseCredito->parecer_juridico,
            'analise_risco' => $analiseCredito->analise_risco,
            'analise_contabil' => $analiseCredito->analise_contabil,
            'limite_desejado' => $analiseCredito->limite_desejado,
            'parecer_analise' => $analiseCredito->parecer_analise,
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
                'observacoes' => $analiseCredito->parecerAltaDirecao->observacoes,
                'motivo_reprovacao_uuid' => $analiseCredito->parecerAltaDirecao->motivo_reprovacao_uuid,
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
                ->sortBy('created_at')
                ->values()
                ->map(fn ($anexo) => [
                    'uuid' => $anexo->uuid,
                    'tipo' => $anexo->tipo ?? 'anexo',
                    'nome_original' => $anexo->nome_original ?: (basename((string) $anexo->pasta) ?: 'anexo'),
                    'referencia_inline' => $anexo->referencia_inline,
                    'download_url' => url(sprintf(
                        '/api/comercial/pipelines/%s/anotacoes/%s/anexos/%s/download',
                        $anotacao->pipeline_uuid,
                        $anotacao->uuid,
                        $anexo->uuid
                    )),
                    'created_at' => $anexo->created_at?->toISOString(),
                ])
                ->values()
                ->all(),
            'created_at' => $anotacao->created_at?->toISOString(),
            'updated_at' => $anotacao->updated_at?->toISOString(),
        ];
    }

    protected function formatHistorico(Pipeline $pipeline): array
    {
        return $pipeline->anotacoes
            ->sortByDesc('created_at')
            ->values()
            ->map(function (Anotacao $anotacao) use ($pipeline): array {
                $item = [
                    'id' => $anotacao->uuid,
                    'autor' => $anotacao->usuario?->nome,
                    'data' => $anotacao->created_at?->format('d-m-Y'),
                    'conteudo' => $anotacao->nota,
                    'destacado' => (int) $anotacao->funil === (int) $pipeline->funil,
                ];

                $inline = $anotacao->anexos
                    ->where('tipo', 'inline')
                    ->sortBy('created_at')
                    ->values()
                    ->map(fn ($anexo) => [
                        'name' => $this->historicoInlineName($anexo->referencia_inline, $anexo->nome_original),
                        'uuid' => $anexo->uuid,
                    ])
                    ->all();

                if ($inline !== []) {
                    $item['inline'] = $inline;
                }

                $anexos = $anotacao->anexos
                    ->where('tipo', 'anexo')
                    ->sortBy('created_at')
                    ->pluck('uuid')
                    ->values()
                    ->all();

                if ($anexos !== []) {
                    $item['anexo'] = $anexos;
                }

                return $item;
            })
            ->all();
    }

    protected function formatPipelineDocumentos(Pipeline $pipeline): array
    {
        $tipos = $this->documentoTiposCatalogo($pipeline);

        return $tipos
            ->map(fn (PipelineDocumentoTipo $tipo) => $this->formatPipelineDocumentoGrupoModel($pipeline, $tipo))
            ->values()
            ->all();
    }

    protected function formatPipelineDocumentoGrupo(Pipeline $pipeline, string $tipoUuid): array
    {
        $tipo = $this->documentoTiposCatalogo($pipeline)
            ->firstWhere('uuid', $tipoUuid);

        if (!$tipo instanceof PipelineDocumentoTipo) {
            return [
                'tipo_uuid' => $tipoUuid,
                'nome' => null,
                'somente_transportadora' => false,
                'arquivos' => [],
            ];
        }

        return $this->formatPipelineDocumentoGrupoModel($pipeline, $tipo);
    }

    private function historicoInlineName(?string $referenciaInline, ?string $nomeOriginal): string
    {
        if (is_string($referenciaInline) && str_starts_with($referenciaInline, 'arquivo-ref:')) {
            return substr($referenciaInline, strlen('arquivo-ref:'));
        }

        return $nomeOriginal ?: 'inline';
    }

    private function resolveLatestProdutoLog(Pipeline $pipeline, PipelineProduto $produto): ?PipelineLog
    {
        $detalheUuid = $produto->detalhe?->uuid;

        return $pipeline->logs
            ->filter(function (PipelineLog $log) use ($produto, $detalheUuid): bool {
                return ($log->entidade === 'pipeline_produto' && $log->entidade_uuid === $produto->uuid)
                    || ($detalheUuid !== null
                        && $log->entidade === 'pipeline_produto_detalhe'
                        && $log->entidade_uuid === $detalheUuid);
            })
            ->sortByDesc(fn (PipelineLog $log) => $log->created_at?->getTimestamp() ?? 0)
            ->first();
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
        return PipelineFunilCatalog::titulo($funil);
    }

    private function formatKanbanDescricao(Pipeline $pipeline): string
    {
        return match ((int) $pipeline->funil) {
            1 => $this->formatFunilContatoDescricao($pipeline),
            2 => $this->formatFunilPropostaDescricao($pipeline),
            3 => $this->formatFunilDocumentacaoDescricao($pipeline),
            4 => $this->formatFunilAnaliseDescricao($pipeline),
            5 => $this->formatFunilContratoDescricao($pipeline),
            6 => 'Ativacao em andamento.',
            7 => 'Treinamento em andamento.',
            8 => 'Pos-venda em andamento.',
            default => 'Sem descricao.',
        };
    }

    private function formatFunilContatoDescricao(Pipeline $pipeline): string
    {
        $telefone = $this->formatTelefoneResumo($this->resolvePessoaTelefone($pipeline));
        $email = $this->resolvePessoaEmail($pipeline);
        $origem = $pipeline->canalOrigem?->nome;

        $linhas = [];

        if ($origem !== null) {
            $linhas[] = 'Origem: ' . $origem;
        }

        if ($telefone !== null) {
            $linhas[] = 'Contato: ' . $telefone;
        }

        if ($email !== null) {
            $linhas[] = 'E-mail: ' . $email;
        }

        if ($linhas === []) {
            return 'Contato nao informado.';
        }

        return implode("\n", $linhas);
    }

    private function formatFunilPropostaDescricao(Pipeline $pipeline): string
    {
        $blocos = $this->activeProdutos($pipeline)
            ->sortBy('created_at')
            ->values()
            ->map(function (PipelineProduto $produto): ?string {
                $detalhe = $produto->detalhe;
                if (!$produto->produtoServico || !$detalhe) {
                    return null;
                }

                return implode(' | ', array_filter([
                    $produto->produtoServico->nome,
                    'Taxa: ' . $this->formatTaxa($detalhe->taxa),
                    'Fat: ' . $this->countTipoFaturamentoDias($detalhe),
                    'Plan. Pag.: conforme agenda do tipo de faturamento',
                ]));
            })
            ->filter()
            ->values();

        if ($blocos->isEmpty()) {
            return 'Proposta sem produtos configurados.';
        }

        return $blocos->implode("\n");
    }

    private function formatFunilDocumentacaoDescricao(Pipeline $pipeline): string
    {
        return 'Documentos upados: ' . (int) ($pipeline->total_documentos ?? 0);
    }

    private function formatFunilAnaliseDescricao(Pipeline $pipeline): string
    {
        $parecer = $pipeline->analiseCredito?->parecerAltaDirecao?->parecer;

        return match ($parecer) {
            'APROVADO' => 'Analise aprovada.',
            'REPROVADO' => 'Analise reprovada.',
            default => 'Analise em andamento.',
        };
    }

    private function formatFunilContratoDescricao(Pipeline $pipeline): string
    {
        return match ($pipeline->analiseCredito?->parecerAltaDirecao?->parecer) {
            'APROVADO' => 'Contrato aprovado.',
            'REPROVADO' => 'Contrato reprovado.',
            default => 'Contrato em andamento.',
        };
    }

    private function resolveTipoEmpresa(Pipeline $pipeline): ?string
    {
        if ($pipeline->pessoa?->transportadora) {
            return 'T';
        }

        if ($pipeline->pessoa?->posto) {
            return 'P';
        }

        return null;
    }

    private function resolvePessoaTelefone(Pipeline $pipeline): ?string
    {
        $pessoa = $pipeline->pessoa;
        if (!$pessoa) {
            return null;
        }

        $contatoPrincipal = $pessoa->contatos
            ->where('ativo', true)
            ->where('principal', true)
            ->firstWhere('telefone_celular', '!=', null);
        if ($contatoPrincipal?->telefone_celular) {
            return $contatoPrincipal->telefone_celular;
        }

        $telefonePrincipal = $pessoa->telefones
            ->where('ativo', true)
            ->where('principal', true)
            ->firstWhere('telefone', '!=', null);
        if ($telefonePrincipal?->telefone) {
            return $telefonePrincipal->telefone;
        }

        $contatoAtivo = $pessoa->contatos
            ->where('ativo', true)
            ->firstWhere('telefone_celular', '!=', null);
        if ($contatoAtivo?->telefone_celular) {
            return $contatoAtivo->telefone_celular;
        }

        $telefoneAtivo = $pessoa->telefones
            ->where('ativo', true)
            ->firstWhere('telefone', '!=', null);

        return $telefoneAtivo?->telefone;
    }

    private function resolvePessoaEmail(Pipeline $pipeline): ?string
    {
        $pessoa = $pipeline->pessoa;
        if (!$pessoa) {
            return null;
        }

        $contatoPrincipal = $pessoa->contatos
            ->where('ativo', true)
            ->where('principal', true)
            ->firstWhere('email', '!=', null);
        if ($contatoPrincipal?->email) {
            return $contatoPrincipal->email;
        }

        $emailPrincipal = $pessoa->emails
            ->where('ativo', true)
            ->where('principal', true)
            ->firstWhere('email', '!=', null);
        if ($emailPrincipal?->email) {
            return $emailPrincipal->email;
        }

        $contatoAtivo = $pessoa->contatos
            ->where('ativo', true)
            ->firstWhere('email', '!=', null);
        if ($contatoAtivo?->email) {
            return $contatoAtivo->email;
        }

        $emailAtivo = $pessoa->emails
            ->where('ativo', true)
            ->firstWhere('email', '!=', null);

        return $emailAtivo?->email;
    }

    /**
     * @return Collection<int, PipelineProduto>
     */
    private function activeProdutos(Pipeline $pipeline): Collection
    {
        return $pipeline->produtos
            ->filter(fn (PipelineProduto $produto) => $produto->deleted_at === null)
            ->values();
    }

    private function countTipoFaturamentoDias($detalhe): int
    {
        return (int) ($detalhe->tipoFaturamento?->dias?->count() ?? 0);
    }

    private function formatTaxa(mixed $taxa): string
    {
        if ($taxa === null || $taxa === '') {
            return '0%';
        }

        $valor = rtrim(rtrim((string) $taxa, '0'), '.');

        return $valor . '%';
    }

    private function formatTelefoneResumo(?string $telefone): ?string
    {
        if ($telefone === null) {
            return null;
        }

        $telefone = trim($telefone);
        if ($telefone === '') {
            return null;
        }

        $digitos = preg_replace('/\D+/', '', $telefone);
        if (!is_string($digitos) || $digitos === '') {
            return $telefone;
        }

        return match (strlen($digitos)) {
            10 => sprintf(
                '(%s) %s-%s',
                substr($digitos, 0, 2),
                substr($digitos, 2, 4),
                substr($digitos, 6, 4)
            ),
            11 => sprintf(
                '(%s) %s-%s',
                substr($digitos, 0, 2),
                substr($digitos, 2, 5),
                substr($digitos, 7, 4)
            ),
            default => $telefone,
        };
    }

    /**
     * @return Collection<int, PipelineDocumentoTipo>
     */
    private function documentoTiposCatalogo(Pipeline $pipeline): Collection
    {
        $tipos = $pipeline->getRelationValue('documentoTiposCatalogo');

        return $tipos instanceof Collection ? $tipos : collect();
    }

    private function formatPipelineDocumentoGrupoModel(Pipeline $pipeline, PipelineDocumentoTipo $tipo): array
    {
        return [
            'tipo_uuid' => $tipo->uuid,
            'nome' => $tipo->nome,
            'somente_transportadora' => (bool) $tipo->somente_transportadora,
            'arquivos' => $pipeline->documentos
                ->where('pipeline_documento_tipo_uuid', $tipo->uuid)
                ->sortBy('created_at')
                ->values()
                ->map(fn (PipelineDocumento $documento) => [
                    'uuid' => $documento->uuid,
                    'nome_original' => $documento->nome_original,
                    'autor' => $documento->usuario?->nome,
                    'data' => $documento->created_at?->format('Y-m-d'),
                    'download_url' => url(sprintf(
                        '/api/comercial/pipelines/%s/documentos/%s/download',
                        $pipeline->uuid,
                        $documento->uuid
                    )),
                ])
                ->all(),
        ];
    }

    /**
     * @return array{funil:int, funil_titulo:string, dias:?int, data_inicio:?string, previsao_termino:?string, status:?string}
     */
    private function resolvePipelineSla(Pipeline $pipeline, bool $includeHistory = false): array
    {
        $dias = $pipeline->slaFunil?->dias !== null ? (int) $pipeline->slaFunil->dias : null;
        $inicio = $this->resolveInicioFunilAtual($pipeline);
        $sla = $this->formatSlaSnapshot(
            (int) $pipeline->funil,
            $dias,
            $inicio,
        );
        unset($sla['data_fim']);

        if ($includeHistory) {
            $sla['historico_funis'] = $this->resolvePipelineSlaHistorico($pipeline);
        }

        return $sla;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolvePipelineSlaHistorico(Pipeline $pipeline): array
    {
        $transacoes = $pipeline->transacoesFunil
            ->sortBy('data')
            ->values();

        $historicoPorFunil = [];

        $transacoes->each(function (TransacaoFunil $transacao, int $index) use ($transacoes, &$historicoPorFunil): void {
                /** @var TransacaoFunil|null $proxima */
                $proxima = $transacoes->get($index + 1);

                $historicoPorFunil[(int) $transacao->funil] = $this->formatSlaSnapshot(
                    (int) $transacao->funil,
                    $transacao->slaFunil?->dias !== null ? (int) $transacao->slaFunil->dias : null,
                    $transacao->data,
                    $proxima?->data,
                );
            });

        ksort($historicoPorFunil);

        return array_values($historicoPorFunil);
    }

    /**
     * @return array{funil:int, funil_titulo:string, dias:?int, data_inicio:?string, previsao_termino:?string, status:?string, data_fim:?string}
     */
    private function formatSlaSnapshot(
        int $funil,
        ?int $dias,
        ?CarbonInterface $inicio,
        ?CarbonInterface $fim = null,
    ): array {
        $dataInicio = $inicio?->copy()->startOfDay();
        $dataFim = $fim?->copy()->startOfDay();
        $previsaoTermino = null;
        $status = null;

        if ($dias !== null && $dataInicio instanceof CarbonInterface) {
            $previsao = $dataInicio->copy()->addDays($dias);
            $previsaoTermino = $previsao->toDateString();

            if ($dataFim instanceof CarbonInterface) {
                $status = $dataFim->gt($previsao) ? 'CONCLUIDO_ATRASADO' : 'CONCLUIDO_NO_PRAZO';
            } else {
                $status = now()->startOfDay()->gt($previsao) ? 'ATRASADO' : 'NO_PRAZO';
            }
        }

        return [
            'funil' => $funil,
            'funil_titulo' => $this->funilTitulo($funil),
            'dias' => $dias,
            'data_inicio' => $dataInicio?->toDateString(),
            'data_fim' => $dataFim?->toDateString(),
            'previsao_termino' => $previsaoTermino,
            'status' => $status,
        ];
    }

    private function resolveInicioFunilAtual(Pipeline $pipeline): ?CarbonInterface
    {
        $transacao = $pipeline->transacoesFunil
            ->where('funil', (int) $pipeline->funil)
            ->sortByDesc(fn (TransacaoFunil $item) => $item->data?->getTimestamp() ?? 0)
            ->first();

        return $transacao?->data ?? $pipeline->created_at;
    }
}
