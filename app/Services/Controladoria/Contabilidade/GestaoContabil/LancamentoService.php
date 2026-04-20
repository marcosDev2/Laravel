<?php

namespace App\Services\Controladoria\Contabilidade\GestaoContabil;

use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Repositories\Crm\PessoaRepository;
use DomainException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LancamentoService
{
    public function __construct(
        private LancamentoRepository $lancamentoRepo,
        private EmpresaRepository $empresaRepo,
        private PessoaRepository $pessoaRepo,
        private HistoricoRepository $historicoRepo,
        private PlanoDeContaRepository $planoRepo,
    ) {
    }

    public function createFromHistorico(array $payload): Lancamento
    {
        $empresaUuid = $this->resolveEmpresa($payload['uuid_pessoa'] ?? null);
        $empresaPessoaUuid = (string) ($payload['uuid_pessoa'] ?? '');
        $pessoaUuid = $this->resolvePessoa($payload['pessoa_uuid'] ?? null);

        $historico = $this->historicoRepo->findByUuid($payload['historico_uuid'] ?? '');
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        if (!$historico->conta_debito_uuid || !$historico->conta_credito_uuid) {
            throw new DomainException('Histórico precisa ter contas de débito e crédito.');
        }

        $lancamentoData = $this->buildLancamentoData($payload, $empresaUuid, $empresaPessoaUuid, $pessoaUuid);

        $detalhes = $this->buildDetalhesPayload(
            valor: $lancamentoData['valor'],
            historicoUuid: $historico->uuid,
            contaDebitoUuid: $historico->conta_debito_uuid,
            contaCreditoUuid: $historico->conta_credito_uuid,
        );

        return $this->lancamentoRepo->createWithDetalhes($lancamentoData, $detalhes);
    }

    public function createFromContas(array $payload): Lancamento
    {
        $empresaUuid = $this->resolveEmpresa($payload['uuid_pessoa'] ?? null);
        $empresaPessoaUuid = (string) ($payload['uuid_pessoa'] ?? '');
        $pessoaUuid = $this->resolvePessoa($payload['pessoa_uuid'] ?? null);

        $historicoUuid = null;
        if (!empty($payload['historico_uuid'])) {
            $historico = $this->historicoRepo->findByUuid($payload['historico_uuid']);
            if (!$historico) {
                throw new DomainException('Histórico não encontrado.');
            }
            $historicoUuid = $historico->uuid;
        }

        $detalhesData = null;
        if (!empty($payload['detalhes'])) {
            $detalhesData = $this->buildCustomDetalhesPayload(
                detalhesInput: $payload['detalhes'],
                historicoUuid: $historicoUuid,
            );

            $payload['valor'] = $detalhesData['valor_total'];
        }

        $lancamentoData = $this->buildLancamentoData($payload, $empresaUuid, $empresaPessoaUuid, $pessoaUuid);

        if ($detalhesData) {
            $detalhes = $detalhesData['detalhes'];
        } else {
            $contaDebitoUuid = $this->resolvePlanoUuid($payload['conta_debito_uuid'] ?? null, 'Conta de débito');
            $contaCreditoUuid = $this->resolvePlanoUuid($payload['conta_credito_uuid'] ?? null, 'Conta de crédito');

            $detalhes = $this->buildDetalhesPayload(
                valor: $lancamentoData['valor'],
                historicoUuid: $historicoUuid,
                contaDebitoUuid: $contaDebitoUuid,
                contaCreditoUuid: $contaCreditoUuid,
            );
        }

        return $this->lancamentoRepo->createWithDetalhes($lancamentoData, $detalhes);
    }

    public function updateLancamento(string $uuid, array $payload): Lancamento
    {
        $lancamento = $this->lancamentoRepo->findByUuid($uuid);
        if (!$lancamento) {
            throw new DomainException('Lançamento não encontrado.');
        }

        $empresaUuid = $lancamento->empresa_uuid;
        $empresaPessoaUuid = (string) ($lancamento->uuid_pessoa ?? '');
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
            return $this->updateLancamentoWithCustomDetalhes(
                $lancamento,
                $lancamentoData,
                $detalhesNormalizados['detalhes'],
                $existingDetalhes
            );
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

    private function buildLancamentoData(
        array $payload,
        string $empresaUuid,
        string $empresaPessoaUuid,
        ?string $pessoaUuid
    ): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'empresa_uuid' => $empresaUuid,
            'uuid_pessoa' => $empresaPessoaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'valor' => $this->normalizeValor($payload['valor'] ?? 0),
            'data_lancamento' => $payload['data_lancamento'],
            'documento' => $payload['documento'] ?? null,
        ];
    }

    private function buildDetalhesPayload(
        string $valor,
        ?string $historicoUuid,
        string $contaDebitoUuid,
        string $contaCreditoUuid
    ): array {
        $base = [
            'historico_uuid' => $historicoUuid,
            'valor' => $valor,
        ];

        return [
            array_merge($base, [
                'uuid' => (string) Str::uuid(),
                'conta_uuid' => $contaDebitoUuid,
                'tipo_lancamento_detalhado' => LancamentoDetalhado::TIPO_DEBITO,
            ]),
            array_merge($base, [
                'uuid' => (string) Str::uuid(),
                'conta_uuid' => $contaCreditoUuid,
                'tipo_lancamento_detalhado' => LancamentoDetalhado::TIPO_CREDITO,
            ]),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $detalhesInput
     * @return array{detalhes: array<int, array<string, string|int|null>>, valor_total: string}
     */
    private function buildCustomDetalhesPayload(
        array $detalhesInput,
        ?string $historicoUuid
    ): array {
        $normalizados = $this->normalizeDetalhesInput(
            $detalhesInput,
            $historicoUuid
        );

        $detalhes = array_map(function (array $detalhe) {
            return array_merge($detalhe['data'], [
                'uuid' => (string) Str::uuid(),
            ]);
        }, $normalizados['detalhes']);

        return [
            'detalhes' => $detalhes,
            'valor_total' => $normalizados['valor_total'],
        ];
    }

    private function resolveTipoDetalhado(mixed $tipo, string $label): int
    {
        if ($tipo === null || $tipo === '') {
            throw new DomainException($label . ' precisa informar o tipo (D para débito, C para crédito).');
        }

        if (is_string($tipo)) {
            $normalized = strtoupper(trim($tipo));
            if ($normalized === 'D') {
                return LancamentoDetalhado::TIPO_DEBITO;
            }
            if ($normalized === 'C') {
                return LancamentoDetalhado::TIPO_CREDITO;
            }
            if (is_numeric($normalized)) {
                $tipo = (int) $normalized;
            }
        }

        $tipoInt = (int) $tipo;

        if (in_array($tipoInt, [LancamentoDetalhado::TIPO_DEBITO, LancamentoDetalhado::TIPO_CREDITO], true)) {
            return $tipoInt;
        }

        throw new DomainException($label . ' precisa ser "D" para débito ou "C" para crédito.');
    }

    /**
     * @param array<int, array<string, mixed>> $detalhesInput
     * @param Collection<string, LancamentoDetalhado>|null $existingDetalhes
     * @return array{detalhes: array<int, array{input_uuid:?string, data: array<string, string|int|null> }>, valor_total: string}
     */
    private function normalizeDetalhesInput(
        array $detalhesInput,
        ?string $defaultHistoricoUuid,
        ?Collection $existingDetalhes = null
    ): array {
        if (count($detalhesInput) < 2) {
            throw new DomainException('Informe pelo menos dois detalhes.');
        }

        $existingDetalhes = $existingDetalhes ?? collect();

        $detalhes = [];
        $totalDebito = 0.0;
        $totalCredito = 0.0;

        foreach ($detalhesInput as $index => $detalhe) {
            $label = 'Detalhe #' . ($index + 1);

            $tipo = $this->resolveTipoDetalhado($detalhe['tipo_lancamento_detalhado'] ?? null, $label);

            $valorFloat = (float) ($detalhe['valor'] ?? 0);
            if ($valorFloat <= 0) {
                throw new DomainException($label . ' precisa informar um valor maior que zero.');
            }
            $valor = $this->normalizeValor($valorFloat);

            $contaUuid = $this->resolvePlanoUuid($detalhe['conta_uuid'] ?? null, 'Conta do ' . strtolower($label));

            $inputUuid = !empty($detalhe['uuid']) ? (string) $detalhe['uuid'] : null;
            $existing = $inputUuid ? $existingDetalhes->get($inputUuid) : null;

            $historicoUuid = $detalhe['historico_uuid'] ?? null;
            if ($historicoUuid !== null && $historicoUuid !== '') {
                $historicoUuid = $this->resolveHistoricoUuidOptional($historicoUuid, $label . ' (histórico)');
            } elseif ($existing) {
                $historicoUuid = $existing->historico_uuid;
            } else {
                $historicoUuid = $defaultHistoricoUuid;
            }

            if ($tipo === LancamentoDetalhado::TIPO_DEBITO) {
                $totalDebito += $valorFloat;
            } else {
                $totalCredito += $valorFloat;
            }

            $detalhes[] = [
                'input_uuid' => $inputUuid,
                'data' => [
                    'historico_uuid' => $historicoUuid,
                    'conta_uuid' => $contaUuid,
                    'tipo_lancamento_detalhado' => $tipo,
                    'valor' => $valor,
                ],
            ];
        }

        if ($totalDebito <= 0 || $totalCredito <= 0) {
            throw new DomainException('É necessário informar ao menos um débito e um crédito.');
        }

        if (abs($totalDebito - $totalCredito) > 0.0001) {
            throw new DomainException('A soma dos débitos precisa ser igual à soma dos créditos.');
        }

        return [
            'detalhes' => $detalhes,
            'valor_total' => $this->normalizeValor($totalDebito),
        ];
    }

    /**
     * @param Collection<string, LancamentoDetalhado> $existingDetalhes
     * @param array<int, array{input_uuid:?string, data: array<string, string|int|null>}> $detalhesNormalizados
     */
    private function updateLancamentoWithCustomDetalhes(
        Lancamento $lancamento,
        array $lancamentoData,
        array $detalhesNormalizados,
        Collection $existingDetalhes
    ): Lancamento {
        return DB::transaction(function () use ($lancamento, $lancamentoData, $detalhesNormalizados, $existingDetalhes) {
            $lancamento->fill($lancamentoData);
            $lancamento->save();

            $processados = [];

            foreach ($detalhesNormalizados as $detalhe) {
                $uuid = $detalhe['input_uuid'];
                $data = $detalhe['data'];

                if ($uuid && $existingDetalhes->has($uuid)) {
                    $detalheModel = $existingDetalhes->get($uuid);
                    $detalheModel->fill($data);
                    if ($detalheModel->trashed()) {
                        $detalheModel->restore();
                    }
                    $detalheModel->save();
                    $processados[] = $detalheModel->uuid;
                } else {
                    $novo = $lancamento->detalhes()->create(array_merge($data, [
                        'uuid' => $uuid ?: (string) Str::uuid(),
                    ]));
                    $processados[] = $novo->uuid;
                }
            }

            foreach ($existingDetalhes as $uuid => $detalheModel) {
                if (!in_array($uuid, $processados, true) && !$detalheModel->trashed()) {
                    $detalheModel->delete();
                }
            }

            return $lancamento->fresh([
                'empresa.pessoa',
                'pessoa',
                'detalhes.historico',
                'detalhes.conta',
                'detalhes.centroDeCusto',
                'detalhes.contaFluxo',
            ]);
        });
    }

    private function resolveHistoricoUuidOptional(?string $uuid, string $label = 'Histórico'): ?string
    {
        if (!$uuid) {
            return null;
        }

        $historico = $this->historicoRepo->findByUuid($uuid);
        if (!$historico) {
            throw new DomainException($label . ' não encontrado.');
        }

        return $historico->uuid;
    }

    /**
     * @return array{0:string,1:string,2:?string}
     */
    private function resolveDetalheContas(Lancamento $lancamento, array $payload): array
    {
        $historicoUuid = $lancamento->detalhes->first()?->historico_uuid;

        if (array_key_exists('historico_uuid', $payload)) {
            if (!empty($payload['historico_uuid'])) {
                $historico = $this->historicoRepo->findByUuid($payload['historico_uuid']);
                if (!$historico) {
                    throw new DomainException('Histórico não encontrado.');
                }
                if (!$historico->conta_debito_uuid || !$historico->conta_credito_uuid) {
                    throw new DomainException('Histórico precisa ter contas de débito e crédito.');
                }

                return [$historico->conta_debito_uuid, $historico->conta_credito_uuid, $historico->uuid];
            }

            $historicoUuid = null;
        }

        $contaDebitoUuid = $lancamento->detalhes
            ->firstWhere('tipo_lancamento_detalhado', LancamentoDetalhado::TIPO_DEBITO)?->conta_uuid;
        $contaCreditoUuid = $lancamento->detalhes
            ->firstWhere('tipo_lancamento_detalhado', LancamentoDetalhado::TIPO_CREDITO)?->conta_uuid;

        if (array_key_exists('conta_debito_uuid', $payload)) {
            $contaDebitoUuid = $this->resolvePlanoUuid($payload['conta_debito_uuid'], 'Conta de débito');
        }

        if (array_key_exists('conta_credito_uuid', $payload)) {
            $contaCreditoUuid = $this->resolvePlanoUuid($payload['conta_credito_uuid'], 'Conta de crédito');
        }

        if (!$contaDebitoUuid || !$contaCreditoUuid) {
            throw new DomainException('Informe contas de débito e crédito válidas.');
        }

        return [$contaDebitoUuid, $contaCreditoUuid, $historicoUuid];
    }

    private function shouldUpdateDetalhes(array $payload): bool
    {
        return array_key_exists('historico_uuid', $payload)
            || array_key_exists('conta_debito_uuid', $payload)
                || array_key_exists('conta_credito_uuid', $payload)
            || array_key_exists('valor', $payload);
    }

    private function resolveEmpresa(?string $uuidPessoa): string
    {
        if (!$uuidPessoa) {
            throw new DomainException('uuid_pessoa é obrigatório.');
        }

        return $this->empresaRepo->getByPessoaUuid($uuidPessoa)->uuid;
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

    private function normalizeValor(float|string $valor): string
    {
        return number_format((float) $valor, 2, '.', '');
    }
}
