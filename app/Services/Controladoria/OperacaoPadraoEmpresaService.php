<?php

namespace App\Services\Controladoria;

use App\Models\Controladoria\OperacaoPadrao;
use App\Models\Controladoria\OperacaoPadraoEmpresa;
use App\Models\Crm\Empresa;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\OperacaoPadraoEmpresaRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\OperacaoPadraoRepository;

use App\Repositories\Crm\EmpresaRepository;
use DomainException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class OperacaoPadraoEmpresaService
{
    public function __construct(
        private OperacaoPadraoEmpresaRepository $pivotRepo,
        private EmpresaRepository $empresaRepo,
        private HistoricoRepository $historicoRepo,
        private CentroDeCustoRepository $centroRepo,
        private PlanoDeContaRepository $planoRepo,
        private OperacaoPadraoRepository $operacaoRepo,
    ) {
    }

    /**
     * Create pivot by operacao uuid. Returns formatted array.
     */
    public function createByOperacaoUuid(string $operacaoUuid, array $payload): array
    {
        $operacao = $this->operacaoRepo->findByUuid($operacaoUuid);
        if (!$operacao) {
            throw new DomainException('Operação padrão não encontrada.');
        }

        $pivot = $this->create($operacao, $payload);
        $pivot->loadMissing('empresa.pessoa', 'historico', 'centroDeCusto', 'contaDebito', 'contaCredito', 'contaFluxo');

        return $this->formatPivot($pivot);
    }

    /**
     * Update pivot by pivot uuid. Returns formatted array.
     */
    public function updateByPivotUuid(string $pivotUuid, array $payload): array
    {
        $pivot = $this->pivotRepo->findByUuid($pivotUuid);
        if (!$pivot) {
            throw new DomainException('Vínculo não encontrado.');
        }

        // ensure operacao is available
        $operacao = $pivot->operacao ?? $this->operacaoRepo->findByUuid($pivot->operacao_padrao_uuid);
        if (!$operacao) {
            throw new DomainException('Operação padrão não encontrada.');
        }

        $updated = $this->updateExisting($operacao, $pivot, $payload);
        $updated->loadMissing('empresa.pessoa', 'historico', 'centroDeCusto', 'contaDebito', 'contaCredito', 'contaFluxo');

        return $this->formatPivot($updated);
    }

    /**
     * Delete pivot by pivot uuid.
     */
    public function deleteByPivotUuid(string $pivotUuid): void
    {
        $pivot = $this->pivotRepo->findByUuid($pivotUuid);
        if (!$pivot) {
            throw new DomainException('Vínculo não encontrado.');
        }

        $operacao = $pivot->operacao ?? $this->operacaoRepo->findByUuid($pivot->operacao_padrao_uuid);
        if (!$operacao) {
            throw new DomainException('Operação padrão não encontrada.');
        }

        $this->delete($operacao, $pivot);
    }

    /**
     * Return the first pivot formatted for a given operacao uuid.
     */
    public function getFirstPivotFormattedByOperacaoUuid(string $operacaoUuid): array
    {
        $operacao = $this->operacaoRepo->findByUuid($operacaoUuid);
        if (!$operacao) {
            throw new DomainException('Operação padrão não encontrada.');
        }

        $operacao->loadMissing('empresas.empresa.pessoa', 'empresas.historico', 'empresas.centroDeCusto', 'empresas.contaDebito', 'empresas.contaCredito', 'empresas.contaFluxo');

        $pivot = $operacao->empresas->first();
        if (!$pivot) {
            throw new DomainException('Vínculo não encontrado para a operação.');
        }

        return $this->formatPivot($pivot);
    }

    /**
     * List all pivots for all operations, formatted.
     *
     * @return array<int, array>
     */
    public function listAllFormattedPivots(): array
    {
        $operacoes = $this->operacaoRepo->listAll();

        $data = $operacoes->flatMap(function (OperacaoPadrao $operacao) {
            $operacao->loadMissing('empresas.empresa.pessoa', 'empresas.historico', 'empresas.centroDeCusto');
            return $operacao->empresas->map(fn(OperacaoPadraoEmpresa $pivot) => $this->formatPivot($pivot));
        })->values();

        return $data->toArray();
    }

    public function getResumoByEmpresaUuid(string $empresaUuid): array
    {
        $empresa = $this->resolveEmpresaByIdentifier($empresaUuid);
        if (!$empresa) {
            throw new DomainException('Empresa não encontrada.');
        }

        $pivots = $this->pivotRepo->listByEmpresaUuid($empresa->uuid);

        return [
            'empresa_uuid' => $empresa->uuid,
            'empresa_nome' => $this->resolveEmpresaNome($empresa),
            'total_operacoes' => $pivots->count(),
            'contas_debito' => $this->extractPlanosUnicos($pivots, 'historico_conta_debito_uuid', 'contaDebito'),
            'contas_credito' => $this->extractPlanosUnicos($pivots, 'historico_conta_credito_uuid', 'contaCredito'),
            'contas_fluxo' => $this->extractPlanosUnicos($pivots, 'conta_fluxo_uuid', 'contaFluxo'),
            'centros_de_custo' => $this->extractCentrosDeCustoUnicos($pivots),
            'operacoes' => $pivots->map(function (OperacaoPadraoEmpresa $pivot) {
                return [
                    'operacao_padrao_empresa_uuid' => $pivot->uuid,
                    'operacao_padrao_uuid' => $pivot->operacao_padrao_uuid,
                    'operacao_padrao_descricao' => $pivot->operacao?->descricao,
                    'historico_uuid' => $pivot->historico_uuid,
                    'historico_nome' => $pivot->historico?->descricao,
                    'conta_debito_uuid' => $pivot->historico_conta_debito_uuid,
                    'conta_debito_nome' => $pivot->contaDebito?->descricao,
                    'conta_credito_uuid' => $pivot->historico_conta_credito_uuid,
                    'conta_credito_nome' => $pivot->contaCredito?->descricao,
                    'conta_fluxo_uuid' => $pivot->conta_fluxo_uuid,
                    'conta_fluxo_nome' => $pivot->contaFluxo?->descricao,
                    'centro_de_custo_uuid' => $pivot->centro_de_custo_uuid,
                    'centro_de_custo_nome' => $pivot->centroDeCusto?->descricao,
                    'ativo' => (bool) $pivot->ativo,
                ];
            })->values()->all(),
        ];
    }

    public function replicateFromEmpresaBase(string $empresaBaseUuid, string $empresaDestinoUuid): array
    {
        $empresaBase = $this->resolveEmpresaByIdentifier($empresaBaseUuid);
        if (!$empresaBase) {
            throw new DomainException('Empresa base não encontrada.');
        }

        $empresaDestino = $this->resolveEmpresaByIdentifier($empresaDestinoUuid);
        if (!$empresaDestino) {
            throw new DomainException('Empresa destino não encontrada.');
        }

        if ((string) $empresaBase->uuid === (string) $empresaDestino->uuid) {
            throw new DomainException('Empresa base e empresa destino devem ser diferentes.');
        }

        $pivotsBase = $this->pivotRepo->listByEmpresaUuid($empresaBase->uuid);
        if ($pivotsBase->isEmpty()) {
            throw new DomainException('Empresa base não possui operações para replicação.');
        }

        $replicadas = [];

        foreach ($pivotsBase as $pivotBase) {
            $payload = [
                'historico_uuid' => $pivotBase->historico_uuid,
                'historico_conta_debito_uuid' => $pivotBase->historico_conta_debito_uuid,
                'historico_conta_credito_uuid' => $pivotBase->historico_conta_credito_uuid,
                'conta_fluxo_uuid' => $pivotBase->conta_fluxo_uuid,
                'centro_de_custo_uuid' => $pivotBase->centro_de_custo_uuid,
                'ativo' => (bool) $pivotBase->ativo,
            ];

            $existente = $this->pivotRepo->findByOperacaoAndEmpresa(
                $pivotBase->operacao_padrao_uuid,
                $empresaDestino->uuid
            );

            if ($existente) {
                $replicado = $this->pivotRepo->update($existente, $payload);
                $acao = 'atualizado';
            } else {
                $replicado = $this->pivotRepo->create(array_merge($payload, [
                    'uuid' => (string) Str::uuid(),
                    'operacao_padrao_uuid' => $pivotBase->operacao_padrao_uuid,
                    'empresa_uuid' => $empresaDestino->uuid,
                ]));
                $acao = 'criado';
            }

            $replicadas[] = [
                'acao' => $acao,
                'operacao_padrao_empresa_uuid' => $replicado->uuid,
                'operacao_padrao_uuid' => $replicado->operacao_padrao_uuid,
                'operacao_padrao_descricao' => $replicado->operacao?->descricao ?? $pivotBase->operacao?->descricao,
                'historico_uuid' => $replicado->historico_uuid,
                'historico_nome' => $replicado->historico?->descricao ?? $pivotBase->historico?->descricao,
                'conta_debito_uuid' => $replicado->historico_conta_debito_uuid,
                'conta_debito_nome' => $replicado->contaDebito?->descricao ?? $pivotBase->contaDebito?->descricao,
                'conta_credito_uuid' => $replicado->historico_conta_credito_uuid,
                'conta_credito_nome' => $replicado->contaCredito?->descricao ?? $pivotBase->contaCredito?->descricao,
                'conta_fluxo_uuid' => $replicado->conta_fluxo_uuid,
                'conta_fluxo_nome' => $replicado->contaFluxo?->descricao ?? $pivotBase->contaFluxo?->descricao,
                'centro_de_custo_uuid' => $replicado->centro_de_custo_uuid,
                'centro_de_custo_nome' => $replicado->centroDeCusto?->descricao ?? $pivotBase->centroDeCusto?->descricao,
                'ativo' => (bool) $replicado->ativo,
            ];
        }

        return [
            'empresa_base_uuid' => $empresaBase->uuid,
            'empresa_base_nome' => $this->resolveEmpresaNome($empresaBase),
            'empresa_destino_uuid' => $empresaDestino->uuid,
            'empresa_destino_nome' => $this->resolveEmpresaNome($empresaDestino),
            'total_replicadas' => count($replicadas),
            'operacoes' => $replicadas,
        ];
    }

    private function formatPivot(OperacaoPadraoEmpresa $pivot): array
    {
        $pivot->loadMissing('empresa.pessoa', 'historico', 'centroDeCusto', 'contaDebito', 'contaCredito', 'contaFluxo');

        $contaFluxoNome = $pivot->contaFluxo?->descricao;
        $contaFluxoUuid = $pivot->contaFluxo?->uuid;

        return [
            'uuid' => $pivot->uuid,
            'empresa_uuid' => $pivot->empresa?->uuid,
            'pessoa_uuid' => $pivot->empresa?->pessoa?->uuid,
            'empresa_nome' => $pivot->empresa?->pessoa?->nome,
            'historico_uuid' => $pivot->historico?->uuid,
            'historico_nome' => $pivot->historico?->descricao,
            'historico_conta_debito_uuid' => $pivot->historico_conta_debito_uuid,
            'historico_conta_debito_nome' => $pivot->contaDebito?->descricao,
            'historico_conta_credito_uuid' => $pivot->historico_conta_credito_uuid,
            'historico_conta_credito_nome' => $pivot->contaCredito?->descricao,
            'conta_fluxo_uuid' => $contaFluxoUuid,
            'conta_fluxo_nome' => $contaFluxoNome,
            'centro_de_custo_uuid' => $pivot->centroDeCusto?->uuid,
            'centro_de_custo_nome' => $pivot->centroDeCusto?->descricao,
            'ativo' => (bool) $pivot->ativo,
        ];
    }

    private function resolveEmpresaNome($empresa): ?string
    {
        return $empresa->pessoa?->nome
            ?? $empresa->pessoa?->razao_social
            ?? $empresa->pessoa?->nome_fantasia;
    }

    /**
     * @return array<int, array{uuid: string, nome: ?string}>
     */
    private function extractPlanosUnicos(Collection $pivots, string $uuidField, string $relation): array
    {
        $map = [];

        foreach ($pivots as $pivot) {
            $uuid = trim((string) ($pivot->{$uuidField} ?? ''));
            if ($uuid === '') {
                continue;
            }

            if (array_key_exists($uuid, $map)) {
                continue;
            }

            $map[$uuid] = [
                'uuid' => $uuid,
                'nome' => $pivot->{$relation}?->descricao,
            ];
        }

        return array_values($map);
    }

    /**
     * @return array<int, array{uuid: string, nome: ?string}>
     */
    private function extractCentrosDeCustoUnicos(Collection $pivots): array
    {
        $map = [];

        foreach ($pivots as $pivot) {
            $uuid = trim((string) ($pivot->centro_de_custo_uuid ?? ''));
            if ($uuid === '') {
                continue;
            }

            if (array_key_exists($uuid, $map)) {
                continue;
            }

            $map[$uuid] = [
                'uuid' => $uuid,
                'nome' => $pivot->centroDeCusto?->descricao,
            ];
        }

        return array_values($map);
    }

    public function create(OperacaoPadrao $operacao, array $payload): OperacaoPadraoEmpresa
    {
        $empresa = $this->resolveEmpresaFromPayload($payload);

        $existing = $this->pivotRepo->findByOperacaoAndEmpresa($operacao->uuid, $empresa->uuid);
        if ($existing) {
            throw new DomainException('Operação padrão já vinculada à empresa.');
        }

        // If operation requires fluxo, ensure caller provided conta_fluxo_uuid
        if (!empty($operacao->precisa_fluxo) && empty($payload['conta_fluxo_uuid'])) {
            throw new DomainException('Operação requer conta fluxo. Informe `conta_fluxo_uuid`.');
        }

        $attributes = $this->buildAttributes($operacao, $payload);

        return $this->pivotRepo->create(array_merge($attributes, [
            'uuid' => (string) Str::uuid(),
            'operacao_padrao_uuid' => $operacao->uuid,
            'empresa_uuid' => $empresa->uuid,
        ]));
    }

    public function updateExisting(OperacaoPadrao $operacao, OperacaoPadraoEmpresa $pivot, array $payload): OperacaoPadraoEmpresa
    {
        if ($pivot->operacao_padrao_uuid !== $operacao->uuid) {
            throw new DomainException('Vínculo informado não pertence à operação.');
        }

        // If operation requires fluxo, ensure there will be a conta_fluxo afterwards
        if (!empty($operacao->precisa_fluxo)) {
            $willHaveContaFluxo = false;
            if (!empty($payload['conta_fluxo_uuid'])) {
                $willHaveContaFluxo = true;
            } elseif (!empty($pivot->conta_fluxo_uuid)) {
                $willHaveContaFluxo = true;
            }

            if (!$willHaveContaFluxo) {
                throw new DomainException('Operação requer conta fluxo. Informe `conta_fluxo_uuid` ou vincule uma conta fluxo existente.');
            }
        }

        $attributes = $this->buildAttributes($operacao, $payload);

        return $this->pivotRepo->update($pivot, $attributes);
    }

    public function syncFromPayload(OperacaoPadrao $operacao, array $payload): OperacaoPadraoEmpresa
    {
        $pivotUuid = $payload['uuid'] ?? null;
        if ($pivotUuid) {
            $pivot = $this->pivotRepo->findByUuid($pivotUuid);
            if (!$pivot) {
                throw new DomainException('Vínculo não encontrado.');
            }

            return $this->updateExisting($operacao, $pivot, $payload);
        }

        $empresa = $this->resolveEmpresaFromPayload($payload);

        $existing = $this->pivotRepo->findByOperacaoAndEmpresa($operacao->uuid, $empresa->uuid);
        if ($existing) {
            return $this->updateExisting($operacao, $existing, $payload);
        }

        return $this->create($operacao, $payload);
    }

    public function delete(OperacaoPadrao $operacao, OperacaoPadraoEmpresa $pivot): void
    {
        if ($pivot->operacao_padrao_uuid !== $operacao->uuid) {
            throw new DomainException('Vínculo informado não pertence à operação.');
        }

        $pivot->delete();
    }

    private function buildAttributes(OperacaoPadrao $operacao, array $payload): array
    {
        $historico = $this->historicoRepo->findByUuid($payload['historico_uuid'] ?? '');
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        if (!$historico->conta_debito_uuid || !$historico->conta_credito_uuid) {
            throw new DomainException('Histórico precisa ter contas de débito e crédito.');
        }

        $centroUuid = null;
        if (!empty($payload['centro_de_custo_uuid'])) {
            $centro = $this->centroRepo->findByUuid($payload['centro_de_custo_uuid']);
            if (!$centro) {
                throw new DomainException('Centro de custo não encontrado.');
            }
            $centroUuid = $centro->uuid;
        }

        $contaFluxoUuid = null;
        // only set conta_fluxo when the operation requires fluxo
        if (!empty($operacao->precisa_fluxo)) {
            if (!empty($payload['conta_fluxo_uuid'])) {
                $plano = $this->planoRepo->findByUuid($payload['conta_fluxo_uuid']);
                if (!$plano) {
                    throw new DomainException('Conta fluxo não encontrada.');
                }
                $contaFluxoUuid = $plano->uuid;
            }
        }

        return [
            'historico_uuid' => $historico->uuid,
            'historico_conta_debito_uuid' => $historico->conta_debito_uuid,
            'historico_conta_credito_uuid' => $historico->conta_credito_uuid,
            'centro_de_custo_uuid' => $centroUuid,
            'conta_fluxo_uuid' => $contaFluxoUuid,
            'ativo' => (bool) Arr::get($payload, 'ativo', true),
        ];
    }

    private function resolveEmpresaFromPayload(array $payload): Empresa
    {
        $empresaUuid = trim((string) ($payload['empresa_uuid'] ?? ''));
        if ($empresaUuid !== '') {
            $empresa = $this->empresaRepo->findByUuid($empresaUuid);
            if ($empresa) {
                return $empresa;
            }

            throw new DomainException('Empresa não encontrada.');
        }

        $pessoaUuid = trim((string) ($payload['pessoa_uuid'] ?? ''));
        if ($pessoaUuid !== '') {
            $empresa = $this->empresaRepo->findByPessoaUuid($pessoaUuid);
            if ($empresa) {
                return $empresa;
            }

            throw new DomainException('Empresa não encontrada para a pessoa informada.');
        }

        throw new DomainException('Pessoa ou empresa obrigatória para novos vínculos.');
    }

    private function resolveEmpresaByIdentifier(string $identifier): ?Empresa
    {
        $empresa = $this->empresaRepo->findByUuid($identifier);
        if ($empresa) {
            return $empresa;
        }

        return $this->empresaRepo->findByPessoaUuid($identifier);
    }
}
