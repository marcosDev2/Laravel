<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\FormatsLancamento;
use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\HandlesLancamentoPersistence;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Crm\Empresa\EmpresaRepository;
use App\Repositories\Crm\Pessoa\PessoaRepository;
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
    ) {
    }

    public function execute(string $uuid, array $payload): array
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
