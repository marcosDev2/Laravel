<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\Pipeline\AnaliseCredito;
use App\Models\Comercial\Pipeline\AnaliseCreditoAnexo;
use App\Models\Comercial\Pipeline\Anotacao;
use App\Models\Comercial\Pipeline\AnotacaoAnexo;
use App\Models\Comercial\Pipeline\ParecerAltaDirecao;
use App\Models\Comercial\Pipeline\Pipeline;
use App\Models\Comercial\Pipeline\PipelineContrato;
use App\Models\Comercial\Pipeline\PipelineContratoParticipante;
use App\Models\Comercial\Pipeline\PipelineDocumento;
use App\Models\Comercial\Pipeline\PipelineProduto;
use App\Models\Comercial\Pipeline\PipelineProdutoDetalhe;
use App\Models\Comercial\Pipeline\ReferenciaComercial;
use App\Models\Comercial\Pipeline\TransacaoFunil;
use App\Models\Comercial\TabelaDeApoio\CanalOrigem;
use App\Models\Comercial\TabelaDeApoio\ConsultorVenda;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamento;
use App\Models\Crm\Pessoa;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PipelineRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = Pipeline::query()
            ->select('comercial.pipeline.*')
            ->leftJoin('crm.pessoa as pessoa_pipeline', 'pessoa_pipeline.uuid', '=', 'comercial.pipeline.pessoa_uuid')
            ->with([
                'canalOrigem',
                'pessoa.contatos',
                'pessoa.telefones',
                'pessoa.emails',
                'slaFunil',
                'produtos.produtoServico',
                'produtos.detalhe.tipoFaturamento.dias.planoPagamento',
                'analiseCredito.parecerAltaDirecao',
                'transacoesFunil',
            ])
            ->withCount([
                'documentos as total_documentos',
            ]);

        if (!empty($params['nome_contato'])) {
            $nomeContato = trim((string) $params['nome_contato']);
            if ($nomeContato !== '') {
                $query->where('comercial.pipeline.nome_contato', 'ilike', '%' . $nomeContato . '%');
            }
        }

        foreach (['pessoa_uuid', 'consultor_venda_uuid', 'canal_origem_uuid'] as $field) {
            if (!empty($params[$field])) {
                $query->where('comercial.pipeline.' . $field, trim((string) $params[$field]));
            }
        }

        if (!empty($params['funil']) && is_numeric($params['funil'])) {
            $funil = (int) $params['funil'];
            if ($funil >= 1 && $funil <= 8) {
                $query->where('comercial.pipeline.funil', $funil);
            }
        }

        $ativoFilter = $this->normalizeBooleanFilter($params['ativo'] ?? null);
        if ($ativoFilter === true || $ativoFilter === false) {
            $query->where('comercial.pipeline.ativo', $ativoFilter);
        }

        return $query
            ->orderByRaw('coalesce(pessoa_pipeline.nome, comercial.pipeline.nome_contato)')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): Pipeline
    {
        return Pipeline::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findByUuid(string $uuid): ?Pipeline
    {
        return Pipeline::query()->where('uuid', $uuid)->first();
    }

    public function findByUuidWithDetailsOrFail(string $uuid): Pipeline
    {
        return Pipeline::query()
            ->with($this->detailRelations())
            ->withCount([
                'produtos as total_produtos',
                'anotacoes as total_anotacoes',
                'transacoesFunil as total_transacoes_funil',
            ])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function paginateCadastradas(int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        return Pipeline::query()
            ->select('comercial.pipeline.*')
            ->leftJoin('crm.pessoa as pessoa_pipeline', 'pessoa_pipeline.uuid', '=', 'comercial.pipeline.pessoa_uuid')
            ->with([
                'pessoa',
                'analiseCredito.parecerAltaDirecao.motivoReprovacao',
            ])
            ->orderByRaw('coalesce(pessoa_pipeline.nome, comercial.pipeline.nome_contato)')
            ->paginate($perPage);
    }

    public function findPessoaOrFail(string $uuid): Pessoa
    {
        return Pessoa::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Pipeline
    {
        return Pipeline::query()->create($data);
    }

    public function createPipelineProduto(Pipeline $pipeline, array $data): PipelineProduto
    {
        return $pipeline->produtos()->create($data);
    }

    public function createPipelineProdutoDetalhe(PipelineProduto $produto, array $data): PipelineProdutoDetalhe
    {
        return $produto->detalhe()->create($data);
    }

    public function update(Pipeline $pipeline, array $data): Pipeline
    {
        $pipeline->fill($data);
        $pipeline->save();

        return $pipeline->refresh();
    }

    public function delete(Pipeline $pipeline): void
    {
        $pipeline->delete();
    }

    public function createTransacaoFunil(Pipeline $pipeline, int $funil): TransacaoFunil
    {
        return $pipeline->transacoesFunil()->create([
            'funil' => $funil,
            'data' => now(),
        ]);
    }

    public function createAnotacao(Pipeline $pipeline, array $data): Anotacao
    {
        return $pipeline->anotacoes()->create($data);
    }

    public function createDocumento(Pipeline $pipeline, array $data): PipelineDocumento
    {
        return $pipeline->documentos()->create($data);
    }

    public function createContrato(Pipeline $pipeline, array $data): PipelineContrato
    {
        return $pipeline->contrato()->create($data);
    }

    public function createAnotacaoAnexo(Anotacao $anotacao, array $data): AnotacaoAnexo
    {
        return $anotacao->anexos()->create($data);
    }

    public function findContratoByPipelineUuid(string $pipelineUuid): ?PipelineContrato
    {
        return PipelineContrato::query()
            ->where('pipeline_uuid', $pipelineUuid)
            ->first();
    }

    public function findContratoByEnvelopeId(string $envelopeId): ?PipelineContrato
    {
        return PipelineContrato::query()
            ->where('envelope_id', $envelopeId)
            ->first();
    }

    public function updateContrato(PipelineContrato $contrato, array $data): PipelineContrato
    {
        $contrato->fill($data);
        $contrato->save();

        return $contrato->refresh();
    }

    public function findAnotacaoForPipelineOrFail(string $pipelineUuid, string $anotacaoUuid): Anotacao
    {
        return Anotacao::query()
            ->with(['anexos', 'usuario'])
            ->where('pipeline_uuid', $pipelineUuid)
            ->where('uuid', $anotacaoUuid)
            ->firstOrFail();
    }

    public function findAnotacaoAnexoForPipelineOrFail(string $pipelineUuid, string $anotacaoUuid, string $anexoUuid): AnotacaoAnexo
    {
        return AnotacaoAnexo::query()
            ->where('uuid', $anexoUuid)
            ->whereHas('anotacao', function ($query) use ($pipelineUuid, $anotacaoUuid) {
                $query->where('pipeline_uuid', $pipelineUuid)
                    ->where('uuid', $anotacaoUuid);
            })
            ->firstOrFail();
    }

    public function findPipelineProdutoForPipelineOrFail(string $pipelineUuid, string $produtoUuid): PipelineProduto
    {
        return PipelineProduto::query()
            ->with('detalhe')
            ->where('uuid', $produtoUuid)
            ->where('pipeline_uuid', $pipelineUuid)
            ->firstOrFail();
    }

    public function findPipelineDocumentoForPipelineOrFail(string $pipelineUuid, string $documentoUuid): PipelineDocumento
    {
        return PipelineDocumento::query()
            ->with(['tipo', 'usuario'])
            ->where('uuid', $documentoUuid)
            ->where('pipeline_uuid', $pipelineUuid)
            ->firstOrFail();
    }

    public function findContratoParticipanteForPipelineOrFail(
        string $pipelineUuid,
        string $participanteUuid
    ): PipelineContratoParticipante {
        return PipelineContratoParticipante::query()
            ->where('uuid', $participanteUuid)
            ->where('pipeline_uuid', $pipelineUuid)
            ->firstOrFail();
    }

    public function findAnaliseCreditoAnexoForPipelineOrFail(string $pipelineUuid, string $anexoUuid): AnaliseCreditoAnexo
    {
        return AnaliseCreditoAnexo::query()
            ->where('uuid', $anexoUuid)
            ->whereHas('analiseCredito', function ($query) use ($pipelineUuid) {
                $query->where('pipeline_uuid', $pipelineUuid);
            })
            ->firstOrFail();
    }

    public function pipelineHasProdutoServico(string $pipelineUuid, string $produtoServicoUuid): bool
    {
        return PipelineProduto::query()
            ->where('pipeline_uuid', $pipelineUuid)
            ->where('produto_servicos_uuid', $produtoServicoUuid)
            ->exists();
    }

    public function pipelineHasDocumentoTipo(string $pipelineUuid, string $tipoUuid): bool
    {
        return PipelineDocumento::query()
            ->where('pipeline_uuid', $pipelineUuid)
            ->where('pipeline_documento_tipo_uuid', $tipoUuid)
            ->exists();
    }

    public function findActivePipelineDocumentoByTipo(string $pipelineUuid, string $tipoUuid): ?PipelineDocumento
    {
        return PipelineDocumento::query()
            ->where('pipeline_uuid', $pipelineUuid)
            ->where('pipeline_documento_tipo_uuid', $tipoUuid)
            ->first();
    }

    public function deleteDocumento(PipelineDocumento $documento): void
    {
        $documento->delete();
    }

    public function deleteContratoParticipante(PipelineContratoParticipante $participante): void
    {
        $participante->delete();
    }

    public function syncProdutos(Pipeline $pipeline, array $produtosPayload): array
    {
        $pipeline->loadMissing([
            'produtos.detalhe',
        ]);

        /** @var Collection<string, PipelineProduto> $existingByUuid */
        $existingByUuid = $pipeline->produtos->keyBy('uuid');
        /** @var Collection<string, PipelineProduto> $existingByProdutoUuid */
        $existingByProdutoUuid = $pipeline->produtos->keyBy('produto_servicos_uuid');

        $result = [
            'created_produtos' => collect(),
            'updated_produtos' => collect(),
            'deleted_produtos' => collect(),
            'created_detalhes' => collect(),
            'updated_detalhes' => collect(),
            'deleted_detalhes' => collect(),
        ];

        $seenProdutoUuids = [];

        foreach ($produtosPayload as $item) {
            $produto = null;

            if (!empty($item['uuid'])) {
                $produto = $existingByUuid->get($item['uuid']);
            }

            if (!$produto) {
                $produto = $existingByProdutoUuid->get($item['produto_servicos_uuid']);
            }

            $produtoData = [
                'produto_servicos_uuid' => $item['produto_servicos_uuid'],
            ];

            if ($produto) {
                $beforeProduto = $produto->toArray();
                $produto = tap($produto)->update($produtoData);
                $produto = $produto->refresh()->load('detalhe');
                $result['updated_produtos']->push([
                    'before' => $beforeProduto,
                    'after' => $produto,
                ]);
            } else {
                $produto = $pipeline->produtos()->create($produtoData);
                $produto->load('detalhe');
                $result['created_produtos']->push($produto);
            }

            $seenProdutoUuids[] = $produto->uuid;

            $detalhe = $produto->detalhe;
            $detalhePayload = [
                'tipo_faturamento_uuid' => $item['detalhe']['tipo_faturamento_uuid'],
                'taxa' => $item['detalhe']['taxa'],
                'taxa_pagamento_agencia' => $item['detalhe']['taxa_pagamento_agencia'] ?? null,
            ];

            if ($detalhe) {
                $beforeDetalhe = $detalhe->toArray();
                $detalhe->update($detalhePayload);
                $detalhe = $detalhe->refresh();
                $result['updated_detalhes']->push([
                    'before' => $beforeDetalhe,
                    'after' => $detalhe,
                ]);
            } else {
                $detalhe = $produto->detalhe()->create($detalhePayload);
                $result['created_detalhes']->push($detalhe);
            }
        }

        $produtosToDelete = $pipeline->produtos
            ->whereNotIn('uuid', $seenProdutoUuids)
            ->values();

        foreach ($produtosToDelete as $produtoToDelete) {
            $produtoToDelete->loadMissing('detalhe');

            if ($produtoToDelete->detalhe) {
                $result['deleted_detalhes']->push($produtoToDelete->detalhe);
                $produtoToDelete->detalhe->delete();
            }

            $result['deleted_produtos']->push($produtoToDelete);
            $produtoToDelete->delete();
        }

        return $result;
    }

    public function firstOrCreateAnaliseCredito(Pipeline $pipeline): AnaliseCredito
    {
        return AnaliseCredito::query()->firstOrCreate(
            ['pipeline_uuid' => $pipeline->uuid],
            ['pipeline_uuid' => $pipeline->uuid]
        );
    }

    public function updateAnaliseCredito(AnaliseCredito $analiseCredito, array $data): AnaliseCredito
    {
        $analiseCredito->fill($data);
        $analiseCredito->save();

        return $analiseCredito->refresh();
    }

    public function replaceReferenciasComerciais(AnaliseCredito $analiseCredito, array $referenciasPayload): array
    {
        $existing = $analiseCredito->referenciasComerciais()->get();
        $created = collect();

        ReferenciaComercial::query()
            ->where('analise_credito_uuid', $analiseCredito->uuid)
            ->delete();

        foreach ($referenciasPayload as $payload) {
            $created->push($analiseCredito->referenciasComerciais()->create($payload));
        }

        return [
            'deleted' => $existing,
            'created' => $created,
        ];
    }

    public function upsertParecerAltaDirecao(AnaliseCredito $analiseCredito, array $payload): array
    {
        $parecer = $analiseCredito->parecerAltaDirecao()->first();
        $before = $parecer?->toArray();

        if ($parecer) {
            $parecer->update($payload);
            $parecer = $parecer->refresh();
        } else {
            $parecer = $analiseCredito->parecerAltaDirecao()->create($payload);
        }

        return [
            'before' => $before,
            'after' => $parecer,
        ];
    }

    public function createAnaliseCreditoAnexo(AnaliseCredito $analiseCredito, string $pasta): AnaliseCreditoAnexo
    {
        return $analiseCredito->anexos()->create([
            'pasta' => $pasta,
        ]);
    }

    public function softDeleteProdutos(Pipeline $pipeline): array
    {
        $pipeline->loadMissing('produtos.detalhe');

        $result = [
            'produtos' => collect(),
            'detalhes' => collect(),
        ];

        foreach ($pipeline->produtos as $produto) {
            if ($produto->detalhe) {
                $result['detalhes']->push($produto->detalhe);
                $produto->detalhe->delete();
            }

            $result['produtos']->push($produto);
            $produto->delete();
        }

        return $result;
    }

    public function pipelineHasApprovedParecer(Pipeline $pipeline): bool
    {
        return ParecerAltaDirecao::query()
            ->whereHas('analiseCredito', fn ($query) => $query->where('pipeline_uuid', $pipeline->uuid))
            ->where('parecer', 'APROVADO')
            ->exists();
    }

    public function canalOrigemAtivoExists(string $uuid): bool
    {
        return CanalOrigem::query()->where('uuid', $uuid)->where('ativo', true)->exists();
    }

    public function consultorVendaAtivoExists(string $uuid): bool
    {
        return ConsultorVenda::query()->where('uuid', $uuid)->where('ativo', true)->exists();
    }

    public function pessoaElegivelExists(string $uuid): bool
    {
        return Pessoa::query()
            ->where('uuid', $uuid)
            ->where('ativo', true)
            ->where(function ($query) {
                $query->where('posto', true)
                    ->orWhere('transportadora', true);
            })
            ->exists();
    }

    public function findBlockingPipelineForPessoa(string $pessoaUuid): ?Pipeline
    {
        return Pipeline::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('ativo', true)
            ->whereBetween('funil', [1, 4])
            ->orderByDesc('funil')
            ->orderByDesc('created_at')
            ->first();
    }

    public function listEligiblePessoas(?string $nome = null): Collection
    {
        return Pessoa::query()
            ->where('ativo', true)
            ->where(function ($query) {
                $query->where('posto', true)
                    ->orWhere('transportadora', true);
            })
            ->when(
                $nome !== null && $nome !== '',
                fn ($query) => $query->where('nome', 'ilike', '%' . $nome . '%')
            )
            ->orderBy('nome')
            ->get(['uuid', 'nome']);
    }

    public function produtoServicoAtivoExists(string $uuid): bool
    {
        return ProdutoServico::query()->where('uuid', $uuid)->where('ativo', true)->exists();
    }

    public function tipoFaturamentoAtivoExists(string $uuid): bool
    {
        return TipoFaturamento::query()->where('uuid', $uuid)->where('ativo', true)->exists();
    }

    public function tipoFaturamentoAtivoHasPlanoConfiguradoEmTodosDias(string $uuid): bool
    {
        return TipoFaturamento::query()
            ->where('uuid', $uuid)
            ->where('ativo', true)
            ->whereHas('dias')
            ->whereDoesntHave('dias', fn ($query) => $query->whereNull('plano_pagamento_uuid'))
            ->exists();
    }

    public function loadSummary(Pipeline $pipeline): Pipeline
    {
        return $pipeline->load([
            'canalOrigem',
            'pessoa',
            'consultorVenda',
            'slaFunil',
            'transacoesFunil',
        ])->loadCount([
            'produtos as total_produtos',
            'anotacoes as total_anotacoes',
        ]);
    }

    public function detailRelations(): array
    {
        return [
            'canalOrigem',
            'pessoa',
            'pessoa.enderecos.cidade.estado',
            'pessoa.sociosVinculos.pessoaSocio',
            'pessoa.sociosVinculos.pessoaSocio.socio.documentos',
            'pessoa.sociosVinculos.qualificacaoSocio',
            'consultorVenda',
            'slaFunil',
            'produtos.produtoServico',
            'produtos.detalhe.tipoFaturamento.dias.planoPagamento',
            'analiseCredito.anexos',
            'analiseCredito.referenciasComerciais',
            'analiseCredito.parecerAltaDirecao',
            'anotacoes.usuario',
            'anotacoes.anexos',
            'documentos.tipo',
            'documentos.usuario',
            'contrato',
            'contratoParticipantes.pessoa',
            'transacoesFunil.slaFunil',
        ];
    }

    private function normalizeBooleanFilter($raw): ?bool
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_bool($raw)) {
            return $raw;
        }

        $value = strtolower((string) $raw);
        if (in_array($value, ['1', 'true', 'ativo', 'yes'], true)) {
            return true;
        }

        if (in_array($value, ['0', 'false', 'inativo', 'no'], true)) {
            return false;
        }

        return null;
    }
}
