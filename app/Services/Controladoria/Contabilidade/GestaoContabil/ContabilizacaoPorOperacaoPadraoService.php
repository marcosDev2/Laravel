<?php

namespace App\Services\Controladoria\Contabilidade\GestaoContabil;

use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\OperacaoPadraoEmpresaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Repositories\Crm\PessoaRepository;
use DomainException;
use Illuminate\Support\Str;

class ContabilizacaoPorOperacaoPadraoService
{
    public function __construct(
        private LancamentoRepository $lancamentoRepo,
        private OperacaoPadraoEmpresaRepository $operacaoPadraoEmpresaRepo,
        private HistoricoRepository $historicoRepo,
        private EmpresaRepository $empresaRepo,
        private PessoaRepository $pessoaRepo,
    ) {
    }

    /**
     * Regra de precedência para contabilização:
     * 1) Se vier historico_uuid no payload, ele sobrescreve o preset.
     * 2) Senão, usa o histórico presetado no vínculo operação+empresa.
     */
    public function contabilizar(array $payload): Lancamento
    {
        $empresaUuid = $this->resolveEmpresa($payload['empresa_uuid'] ?? null);
        $pessoaUuid = $this->resolvePessoa($payload['pessoa_uuid'] ?? null);
        $operacaoPadraoEmpresaUuid = (string) ($payload['operacao_padrao_empresa_uuid'] ?? '');
        $operacaoPadraoUuid = (string) ($payload['operacao_padrao_uuid'] ?? '');

        if ($operacaoPadraoEmpresaUuid === '' && $operacaoPadraoUuid === '') {
            throw new DomainException('Informe operacao_padrao_empresa_uuid ou operacao_padrao_uuid.');
        }

        $vinculo = null;
        if ($operacaoPadraoEmpresaUuid !== '') {
            $vinculo = $this->operacaoPadraoEmpresaRepo->findAtivoByUuidAndEmpresa($operacaoPadraoEmpresaUuid, $empresaUuid);
            if (!$vinculo) {
                $vinculoSemFiltroAtivo = $this->operacaoPadraoEmpresaRepo->findByUuid($operacaoPadraoEmpresaUuid);
                if ($vinculoSemFiltroAtivo && !$vinculoSemFiltroAtivo->ativo) {
                    throw new DomainException(
                        "Vínculo encontrado, mas está inativo para vínculo {$operacaoPadraoEmpresaUuid} e empresa {$empresaUuid}."
                    );
                }

                throw new DomainException(
                    "Não existe vínculo ativo em operacao_padrao_empresa para vínculo {$operacaoPadraoEmpresaUuid} e empresa {$empresaUuid}."
                );
            }
        } else {
            $vinculo = $this->operacaoPadraoEmpresaRepo->findAtivoByOperacaoAndEmpresa($operacaoPadraoUuid, $empresaUuid);
            if (!$vinculo) {
                $vinculoSemFiltroAtivo = $this->operacaoPadraoEmpresaRepo->findByOperacaoAndEmpresa($operacaoPadraoUuid, $empresaUuid);
                if ($vinculoSemFiltroAtivo && !$vinculoSemFiltroAtivo->ativo) {
                    throw new DomainException(
                        "Vínculo encontrado, mas está inativo para operação {$operacaoPadraoUuid} e empresa {$empresaUuid}."
                    );
                }

                throw new DomainException(
                    "Não existe vínculo ativo em operacao_padrao_empresa para operação {$operacaoPadraoUuid} e empresa {$empresaUuid}."
                );
            }
        }

        $historicoOverrideUuid = (string) ($payload['historico_uuid'] ?? '');
        $historicoUuid = null;
        $contaDebitoUuid = null;
        $contaCreditoUuid = null;

        if ($historicoOverrideUuid !== '') {
            $historico = $this->historicoRepo->findByUuid($historicoOverrideUuid);
            if (!$historico) {
                throw new DomainException('Histórico de override não encontrado.');
            }

            if (!$historico->conta_debito_uuid || !$historico->conta_credito_uuid) {
                throw new DomainException('Histórico de override precisa ter contas de débito e crédito.');
            }

            $historicoUuid = $historico->uuid;
            $contaDebitoUuid = $historico->conta_debito_uuid;
            $contaCreditoUuid = $historico->conta_credito_uuid;
        } else {
            $historicoUuid = $vinculo->historico_uuid;
            $contaDebitoUuid = $vinculo->historico_conta_debito_uuid;
            $contaCreditoUuid = $vinculo->historico_conta_credito_uuid;

            if ((!$contaDebitoUuid || !$contaCreditoUuid) && $historicoUuid) {
                $historico = $this->historicoRepo->findByUuid($historicoUuid);
                if ($historico) {
                    $contaDebitoUuid = $contaDebitoUuid ?: $historico->conta_debito_uuid;
                    $contaCreditoUuid = $contaCreditoUuid ?: $historico->conta_credito_uuid;
                }
            }
        }

        if (!$contaDebitoUuid || !$contaCreditoUuid) {
            throw new DomainException('Não foi possível resolver as contas de débito e crédito para a contabilização.');
        }

        if (!isset($payload['data_lancamento']) || !$payload['data_lancamento']) {
            throw new DomainException('Data de lançamento obrigatória.');
        }

        $valor = $this->normalizeValor($payload['valor'] ?? 0);
        if ((float) $valor <= 0) {
            throw new DomainException('Valor deve ser maior que zero.');
        }

        $lancamentoData = [
            'uuid' => (string) Str::uuid(),
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'valor' => $valor,
            'data_lancamento' => $payload['data_lancamento'],
            'documento' => $payload['documento'] ?? null,
        ];

        $detalhes = [
            [
                'uuid' => (string) Str::uuid(),
                'historico_uuid' => $historicoUuid,
                'conta_uuid' => $contaDebitoUuid,
                'tipo_lancamento_detalhado' => LancamentoDetalhado::TIPO_DEBITO,
                'valor' => $valor,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'historico_uuid' => $historicoUuid,
                'conta_uuid' => $contaCreditoUuid,
                'tipo_lancamento_detalhado' => LancamentoDetalhado::TIPO_CREDITO,
                'valor' => $valor,
            ],
        ];

        return $this->lancamentoRepo->createWithDetalhes($lancamentoData, $detalhes);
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

    private function normalizeValor(float|string $valor): string
    {
        return number_format((float) $valor, 2, '.', '');
    }
}
