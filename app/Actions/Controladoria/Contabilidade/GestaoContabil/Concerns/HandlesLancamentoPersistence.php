<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns;

use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait HandlesLancamentoPersistence
{
    protected function buildLancamentoData(
        array $payload,
        string $empresaUuid,
        ?string $pessoaUuid
    ): array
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

    protected function buildDetalhesPayload(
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

    protected function buildCustomDetalhesPayload(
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

    /**
     * @return array{0:string,1:string,2:?string}
     */
    protected function resolveDetalheContas(Lancamento $lancamento, array $payload): array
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

    protected function shouldUpdateDetalhes(array $payload): bool
    {
        return array_key_exists('historico_uuid', $payload)
            || array_key_exists('conta_debito_uuid', $payload)
            || array_key_exists('conta_credito_uuid', $payload)
            || array_key_exists('valor', $payload);
    }

    protected function resolveEmpresa(?string $uuid): string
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

    protected function resolvePessoa(?string $uuid): ?string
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

    protected function resolvePlanoUuid(?string $uuid, string $label): string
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

    protected function resolveHistoricoUuidOptional(?string $uuid, string $label = 'Histórico'): ?string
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

    protected function normalizeValor(float|string $valor): string
    {
        return number_format((float) $valor, 2, '.', '');
    }

    protected function resolveTipoDetalhado(mixed $tipo, string $label): int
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
    protected function normalizeDetalhesInput(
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

            $inputUuid = !empty($detalhe['uuid']) ? (string) $detalhe['uuid'] : null;
            $existing = $inputUuid ? $existingDetalhes->get($inputUuid) : null;

            if ($existing === null && $inputUuid) {
                // UUID não pertence ao lançamento atual; trata como novo registro.
                $existing = null;
            }

            if (array_key_exists('tipo_lancamento_detalhado', $detalhe) && $detalhe['tipo_lancamento_detalhado'] !== null && $detalhe['tipo_lancamento_detalhado'] !== '') {
                $tipo = $this->resolveTipoDetalhado($detalhe['tipo_lancamento_detalhado'], $label);
            } elseif ($existing) {
                $tipo = (int) $existing->tipo_lancamento_detalhado;
            } else {
                throw new DomainException($label . ' precisa informar o tipo (D para débito, C para crédito).');
            }

            if (array_key_exists('valor', $detalhe) && $detalhe['valor'] !== null && $detalhe['valor'] !== '') {
                $valorFloat = (float) $detalhe['valor'];
            } elseif ($existing) {
                $valorFloat = (float) $existing->valor;
            } else {
                throw new DomainException($label . ' precisa informar um valor.');
            }

            if ($valorFloat <= 0) {
                throw new DomainException($label . ' precisa informar um valor maior que zero.');
            }
            $valor = $this->normalizeValor($valorFloat);

            if (array_key_exists('conta_uuid', $detalhe) && $detalhe['conta_uuid']) {
                $contaUuid = $this->resolvePlanoUuid($detalhe['conta_uuid'], 'Conta do ' . strtolower($label));
            } elseif ($existing) {
                $contaUuid = $existing->conta_uuid;
            } else {
                throw new DomainException($label . ' precisa informar uma conta contábil.');
            }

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

    protected function updateLancamentoWithCustomDetalhes(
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

            // Soft delete detalhes que não vieram no payload.
            foreach ($existingDetalhes as $detalheModel) {
                if (in_array($detalheModel->uuid, $processados, true)) {
                    continue;
                }

                if (!$detalheModel->trashed()) {
                    $detalheModel->delete();
                }
            }

                return $lancamento->fresh([
                    'empresa.pessoa',
                    'pessoa',
                    'detalhes.historico',
                    'detalhes.conta',
                ]);
        });
    }
}
