<?php

namespace App\Services\Controladoria\Contabilidade\GestaoContabil;

use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Crm\Empresa\EmpresaRepository;
use App\Repositories\Crm\Pessoa\PessoaRepository;
use DomainException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class LancamentoService
{
    public function __construct(
        private LancamentoRepository $lancamentoRepo,
        private EmpresaRepository $empresaRepo,
        private PessoaRepository $pessoaRepo,
        private HistoricoRepository $historicoRepo,
        private PlanoDeContaRepository $planoRepo,
        private CentroDeCustoRepository $centroRepo,
    ) {
    }

    public function createFromHistorico(array $payload): Lancamento
    {
        $empresaUuid = $this->resolveEmpresa($payload['empresa_uuid'] ?? null);
        $pessoaUuid = $this->resolvePessoa($payload['pessoa_uuid'] ?? null);

        $historico = $this->historicoRepo->findByUuid($payload['historico_uuid'] ?? '');
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        if (!$historico->conta_debito_uuid || !$historico->conta_credito_uuid) {
            throw new DomainException('Histórico precisa ter contas de débito e crédito.');
        }

        $lancamentoData = $this->buildLancamentoData($payload, $empresaUuid, $pessoaUuid);
        $detalhe = $this->buildDetalheData(
            payload: $payload,
            historicoUuid: $historico->uuid,
            contaDebitoUuid: $historico->conta_debito_uuid,
            contaCreditoUuid: $historico->conta_credito_uuid,
            defaultValor: $lancamentoData['valor']
        );

        return $this->lancamentoRepo->createWithDetalhes($lancamentoData, [$detalhe]);
    }

    public function createFromContas(array $payload): Lancamento
    {
        $empresaUuid = $this->resolveEmpresa($payload['empresa_uuid'] ?? null);
        $pessoaUuid = $this->resolvePessoa($payload['pessoa_uuid'] ?? null);

        $contaDebitoUuid = $this->resolvePlanoUuid($payload['conta_debito_uuid'] ?? null, 'Conta de débito');
        $contaCreditoUuid = $this->resolvePlanoUuid($payload['conta_credito_uuid'] ?? null, 'Conta de crédito');

        $historicoUuid = null;
        if (!empty($payload['historico_uuid'])) {
            $historico = $this->historicoRepo->findByUuid($payload['historico_uuid']);
            if (!$historico) {
                throw new DomainException('Histórico não encontrado.');
            }
            $historicoUuid = $historico->uuid;
        }

        $lancamentoData = $this->buildLancamentoData($payload, $empresaUuid, $pessoaUuid);
        $detalhe = $this->buildDetalheData(
            payload: $payload,
            historicoUuid: $historicoUuid,
            contaDebitoUuid: $contaDebitoUuid,
            contaCreditoUuid: $contaCreditoUuid,
            defaultValor: $lancamentoData['valor']
        );

        return $this->lancamentoRepo->createWithDetalhes($lancamentoData, [$detalhe]);
    }

    public function updateLancamento(string $uuid, array $payload): Lancamento
    {
        $lancamento = $this->lancamentoRepo->findByUuid($uuid);
        if (!$lancamento) {
            throw new DomainException('Lançamento não encontrado.');
        }

        $empresaUuid = $payload['empresa_uuid'] ?? $lancamento->empresa_uuid;
        if (isset($payload['empresa_uuid'])) {
            $empresaUuid = $this->resolveEmpresa($payload['empresa_uuid']);
        }

        $pessoaUuid = $payload['pessoa_uuid'] ?? $lancamento->pessoa_uuid;
        if (array_key_exists('pessoa_uuid', $payload)) {
            $pessoaUuid = $this->resolvePessoa($payload['pessoa_uuid']);
        }

        $valor = $payload['valor'] ?? $lancamento->valor;
        $lancamentoData = [
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'valor' => $this->normalizeValor($valor),
            'data_lancamento' => Arr::get($payload, 'data_lancamento', $lancamento->data_lancamento),
            'documento' => Arr::get($payload, 'documento', $lancamento->documento),
        ];

        $detalhesPayload = [];
        if ($this->shouldUpdateDetalhes($payload)) {
            $existingDetalhe = $lancamento->detalhes->first();
            $detalhesPayload[] = $this->buildDetalheUpdateData($payload, $existingDetalhe, $lancamentoData['valor']);
        }

        return $this->lancamentoRepo->updateWithDetalhes($lancamento, $lancamentoData, $detalhesPayload);
    }

    public function deleteLancamento(string $uuid): void
    {
        $lancamento = $this->lancamentoRepo->findByUuid($uuid);
        if (!$lancamento) {
            throw new DomainException('Lançamento não encontrado.');
        }

        $this->lancamentoRepo->deleteByUuid($uuid);
    }

    private function buildLancamentoData(array $payload, string $empresaUuid, ?string $pessoaUuid): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'valor' => $this->normalizeValor($payload['valor'] ?? 0),
            'data_lancamento' => $payload['data_lancamento'],
            'documento' => $payload['documento'] ?? null,
        ];
    }

    private function buildDetalheData(array $payload, ?string $historicoUuid, string $contaDebitoUuid, string $contaCreditoUuid, string $defaultValor): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'historico_uuid' => $historicoUuid,
            'conta_debito_uuid' => $contaDebitoUuid,
            'conta_credito_uuid' => $contaCreditoUuid,
            'valor' => $this->normalizeValor($payload['valor'] ?? $defaultValor),
            'centro_custo_uuid' => $this->resolveCentroUuid($payload['centro_custo_uuid'] ?? null),
            'conta_fluxo_uuid' => $this->safePlanoUuid($payload['conta_fluxo_uuid'] ?? null),
        ];
    }

    private function buildDetalheUpdateData(array $payload, ?LancamentoDetalhado $existingDetalhe, string $valorPadrao): array
    {
        $historicoUuid = $existingDetalhe?->historico_uuid;
        $contaDebitoUuid = $existingDetalhe?->conta_debito_uuid;
        $contaCreditoUuid = $existingDetalhe?->conta_credito_uuid;

        if (array_key_exists('historico_uuid', $payload)) {
            if ($payload['historico_uuid']) {
                $historico = $this->historicoRepo->findByUuid($payload['historico_uuid']);
                if (!$historico) {
                    throw new DomainException('Histórico não encontrado.');
                }
                if (!$historico->conta_debito_uuid || !$historico->conta_credito_uuid) {
                    throw new DomainException('Histórico precisa ter contas de débito e crédito.');
                }
                $historicoUuid = $historico->uuid;
                $contaDebitoUuid = $historico->conta_debito_uuid;
                $contaCreditoUuid = $historico->conta_credito_uuid;
            } else {
                $historicoUuid = null;
            }
        }

        if (array_key_exists('conta_debito_uuid', $payload)) {
            $contaDebitoUuid = $this->resolvePlanoUuid($payload['conta_debito_uuid'], 'Conta de débito');
        }

        if (array_key_exists('conta_credito_uuid', $payload)) {
            $contaCreditoUuid = $this->resolvePlanoUuid($payload['conta_credito_uuid'], 'Conta de crédito');
        }

        if (!$contaDebitoUuid || !$contaCreditoUuid) {
            throw new DomainException('Informe contas de débito e crédito válidas.');
        }

        return [
            'uuid' => (string) Str::uuid(),
            'historico_uuid' => $historicoUuid,
            'conta_debito_uuid' => $contaDebitoUuid,
            'conta_credito_uuid' => $contaCreditoUuid,
            'valor' => $this->normalizeValor($payload['valor'] ?? $valorPadrao),
            'centro_custo_uuid' => $this->resolveCentroUuid($payload['centro_custo_uuid'] ?? ($existingDetalhe?->centro_custo_uuid)),
            'conta_fluxo_uuid' => $this->safePlanoUuid($payload['conta_fluxo_uuid'] ?? ($existingDetalhe?->conta_fluxo_uuid)),
        ];
    }

    private function shouldUpdateDetalhes(array $payload): bool
    {
        return array_key_exists('historico_uuid', $payload)
            || array_key_exists('conta_debito_uuid', $payload)
            || array_key_exists('conta_credito_uuid', $payload)
            || array_key_exists('centro_custo_uuid', $payload)
            || array_key_exists('conta_fluxo_uuid', $payload)
            || array_key_exists('valor', $payload);
    }

    private function resolveEmpresa(?string $uuid): string
    {
        if (!$uuid) {
            throw new DomainException('Empresa obrigatória.');
        }

        $empresa = $this->empresaRepo->findByUuid($uuid);
        if (!$empresa) {
            throw new DomainException('Empresa não encontrada.');
        }

        return $empresa->uuid;
    }

    private function resolvePessoa(?string $uuid): ?string
    {
        if (!$uuid) {
            return null;
        }

        $pessoa = $this->pessoaRepo->findByUuid($uuid);
        if (!$pessoa) {
            throw new DomainException('Pessoa não encontrada.');
        }

        return $pessoa->uuid;
    }

    private function resolveCentroUuid(?string $uuid): ?string
    {
        if (!$uuid) {
            return null;
        }

        $centro = $this->centroRepo->findByUuid($uuid);
        if (!$centro) {
            throw new DomainException('Centro de custo não encontrado.');
        }

        return $centro->uuid;
    }

    private function resolvePlanoUuid(?string $uuid, string $label): string
    {
        if (!$uuid) {
            throw new DomainException($label . ' obrigatória.');
        }

        $conta = $this->planoRepo->findByUuid($uuid);
        if (!$conta) {
            throw new DomainException($label . ' não encontrada.');
        }

        return $conta->uuid;
    }

    private function safePlanoUuid(?string $uuid): ?string
    {
        if (!$uuid) {
            return null;
        }

        $conta = $this->planoRepo->findByUuid($uuid);
        if (!$conta) {
            throw new DomainException('Conta fluxo não encontrada.');
        }

        return $conta->uuid;
    }

    private function normalizeValor(float|string $valor): string
    {
        return number_format((float) $valor, 2, '.', '');
    }
}
