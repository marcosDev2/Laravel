<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\FormatsLancamento;
use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\HandlesLancamentoPersistence;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Repositories\Crm\PessoaRepository;
use App\Services\Controladoria\EmpresaCadastroCompatibilityService;
use DomainException;
use Illuminate\Support\Arr;

class UpdateLancamentoAction
{
    use FormatsLancamento;
    use HandlesLancamentoPersistence;

    public function __construct(
        private LancamentoRepository $lancamentoRepo,
        private EmpresaRepository $empresaRepo,
        private PessoaRepository $pessoaRepo,
        private HistoricoRepository $historicoRepo,
        private PlanoDeContaRepository $planoRepo,
        private EmpresaCadastroCompatibilityService $compatibilityService,
    ) {
    }

    public function execute(string $uuid, array $payload): array
    {
        $lancamento = $this->lancamentoRepo->findByUuid($uuid);
        if (!$lancamento) {
            throw new DomainException('Lançamento não encontrado.');
        }

        $empresaUuid = $lancamento->empresa_uuid;
        $empresaPessoaUuid = $lancamento->relationLoaded('empresa')
            ? (string) ($lancamento->empresa?->pessoa_uuid ?? '')
            : '';
        if (array_key_exists('uuid_pessoa', $payload)) {
            $empresaUuid = $this->resolveEmpresa($payload['uuid_pessoa']);
            $empresaPessoaUuid = (string) ($payload['uuid_pessoa'] ?? '');
        }

        $pessoaUuid = $payload['pessoa_uuid'] ?? $lancamento->pessoa_uuid;
        if (array_key_exists('pessoa_uuid', $payload)) {
            $pessoaUuid = $this->resolvePessoa($payload['pessoa_uuid']);
        }

        $detalhesInput = $payload['detalhes'] ?? null;
        $detalhesNormalizados = null;
        $existingDetalhes = null;

        if (is_array($detalhesInput)) {
            $existingDetalhes = $lancamento->detalhes()->withTrashed()->get()->keyBy('uuid');

            $historicoDefault = array_key_exists('historico_uuid', $payload)
                ? $this->resolveHistoricoUuidOptional($payload['historico_uuid'])
                : ($existingDetalhes->first()?->historico_uuid ?? null);

            $detalhesNormalizados = $this->normalizeDetalhesInput(
                $detalhesInput,
                $historicoDefault,
                $existingDetalhes
            );

            $valor = $detalhesNormalizados['valor_total'];
        } else {
            $valor = $payload['valor'] ?? $lancamento->valor;
        }

        $lancamentoData = [
            'empresa_uuid' => $empresaUuid,
            'uuid_pessoa' => $empresaPessoaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'valor' => $this->normalizeValor($valor),
            'data_lancamento' => Arr::get($payload, 'data_lancamento', $lancamento->data_lancamento),
            'documento' => Arr::get($payload, 'documento', $lancamento->documento),
        ];

        if (is_array($detalhesInput)) {
            $lancamento = $this->updateLancamentoWithCustomDetalhes(
                $lancamento,
                $lancamentoData,
                $detalhesNormalizados['detalhes'],
                $existingDetalhes
            );

            return ['data' => $this->formatLancamento($lancamento)];
        }

        $detalhesPayload = [];
        if ($this->shouldUpdateDetalhes($payload)) {
            $lancamento->loadMissing('detalhes');
            [$contaDebitoUuid, $contaCreditoUuid, $historicoUuid] = $this->resolveDetalheContas($lancamento, $payload);

            if ($historicoUuid) {
                $this->compatibilityService->assertHistoricoSupportsEmpresas($historicoUuid, [$empresaPessoaUuid]);
            }
            $this->compatibilityService->assertPlanoSupportsEmpresas($contaDebitoUuid, [$empresaPessoaUuid], 'Conta de débito');
            $this->compatibilityService->assertPlanoSupportsEmpresas($contaCreditoUuid, [$empresaPessoaUuid], 'Conta de crédito');

            $detalhesPayload = $this->buildDetalhesPayload(
                valor: $lancamentoData['valor'],
                historicoUuid: $historicoUuid,
                contaDebitoUuid: $contaDebitoUuid,
                contaCreditoUuid: $contaCreditoUuid,
            );
        }

        $lancamento = $this->lancamentoRepo->updateWithDetalhes($lancamento, $lancamentoData, $detalhesPayload);

        return ['data' => $this->formatLancamento($lancamento)];
    }
}
