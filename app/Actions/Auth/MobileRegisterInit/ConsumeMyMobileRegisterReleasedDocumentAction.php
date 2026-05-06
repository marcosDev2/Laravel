<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Actions\Lancamento\ConsumirLancamentosAction;
use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use App\Enums\TipoPagamentoConsumo;
use App\Models\Faturamento\ParametroAppConsumoDefault;
use App\Models\Faturamento\ParametroAppConsumoPessoa;
use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Repositories\Crm\DadoBancarioRepository;
use App\Repositories\Crm\PessoaPixRepository;
use App\Repositories\Lancamento\MotoristaDocumentoLiberadoRepository;
use App\Services\Faturamento\ParametroAppConsumoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsumeMyMobileRegisterReleasedDocumentAction
{
    public function __construct(
        private readonly MobileRegisterRepository $mobileRegisterRepository,
        private readonly DadoBancarioRepository $dadoBancarioRepository,
        private readonly PessoaPixRepository $pessoaPixRepository,
        private readonly MotoristaDocumentoLiberadoRepository $motoristaDocumentoLiberadoRepository,
        private readonly ParametroAppConsumoService $parametroAppConsumoService,
        private readonly ConsumirLancamentosAction $consumirLancamentosAction,
    ) {
    }

    public function execute(
        User $user,
        string $lancamentoItemUuid,
        ?float $pesoChegada,
        ?float $valorConsumo,
        TipoPagamentoConsumo $tipoPagamento,
        ?string $pixUuid,
        ?string $dadoBancarioUuid,
    ): array {
        $profile = $this->mobileRegisterRepository->findProfileByUserUuidOrFail($user->uuid);

        if (! is_string($profile->pessoa_uuid) || $profile->pessoa_uuid === '') {
            throw ValidationException::withMessages([
                'pessoa_uuid' => ['O usuário autenticado não possui uma pessoa vinculada para consumir documentos liberados.'],
            ]);
        }

        $cpf = $this->onlyDigits((string) ($profile->pessoa?->cpf_cnpj ?? $user->cpf ?? ''));
        $documento = $this->motoristaDocumentoLiberadoRepository->findDisponivelForMotorista(
            $lancamentoItemUuid,
            $profile->pessoa_uuid,
            $cpf !== '' ? $cpf : null,
        );

        if ($documento === null) {
            throw ValidationException::withMessages([
                'lancamento_item_uuid' => ['O documento informado não está disponível para consumo para o motorista autenticado.'],
            ]);
        }

        $tipoParceiro = $this->parametroAppConsumoService->inferTipoParceiroFromProfile($profile);

        if ($tipoParceiro === null || ! is_string($documento->produto_uuid) || $documento->produto_uuid === '') {
            throw ValidationException::withMessages([
                'lancamento_item_uuid' => ['Não foi possível resolver a configuração de consumo para o documento informado.'],
            ]);
        }

        $parametroConsumo = $this->parametroAppConsumoService->resolveForPessoaProduto(
            $profile->pessoa_uuid,
            $tipoParceiro,
            $documento->produto_uuid,
        );

        if ($parametroConsumo === null) {
            throw ValidationException::withMessages([
                'lancamento_item_uuid' => ['Não existe configuração de consumo ativa para esse parceiro e produto.'],
            ]);
        }

        $limiteDiario = $this->parametroAppConsumoService->resolveDailyLimitForPessoa(
            $profile->pessoa_uuid,
            $tipoParceiro,
        );

        $this->assertConsumptionLimits(
            pessoaUuid: $profile->pessoa_uuid,
            produtoUuid: $documento->produto_uuid,
            maxConsumptionsTotal: $this->resolveMaxConsumptionsTotal($parametroConsumo),
            maxConsumptionsDay: $this->resolveMaxConsumptionsDay($limiteDiario?->max_consumos_dia ?? null),
        );

        $valorUtilizado = $this->resolveValorUtilizado($documento, $valorConsumo);
        $taxaPercentual = $this->resolveTaxa($parametroConsumo);
        $valorTaxaBeneficiario = round($valorUtilizado * ($taxaPercentual / 100), 2);
        $parametroConsumoUuid = $parametroConsumo instanceof ParametroAppConsumoPessoa
            ? $parametroConsumo->uuid
            : null;

        return match ($tipoPagamento) {
            TipoPagamentoConsumo::PIX => $this->consumeWithPix(
                user: $user,
                pessoaUuid: $profile->pessoa_uuid,
                lancamentoItemUuid: $lancamentoItemUuid,
                pesoChegada: $pesoChegada,
                valorUtilizado: $valorUtilizado,
                pixUuid: $pixUuid,
                parametroConsumoUuid: $parametroConsumoUuid,
                taxaPercentual: $taxaPercentual,
                valorTaxaBeneficiario: $valorTaxaBeneficiario,
                favorecidoNome: (string) ($profile->pessoa?->nome ?? $user->nome ?? ''),
                favorecidoDocumento: $cpf !== '' ? $cpf : null,
            ),
            TipoPagamentoConsumo::DEPOSITO_CONTA => $this->consumeWithBankAccount(
                user: $user,
                pessoaUuid: $profile->pessoa_uuid,
                lancamentoItemUuid: $lancamentoItemUuid,
                pesoChegada: $pesoChegada,
                valorUtilizado: $valorUtilizado,
                dadoBancarioUuid: $dadoBancarioUuid,
                parametroConsumoUuid: $parametroConsumoUuid,
                taxaPercentual: $taxaPercentual,
                valorTaxaBeneficiario: $valorTaxaBeneficiario,
                favorecidoNome: (string) ($profile->pessoa?->nome ?? $user->nome ?? ''),
                favorecidoDocumento: $cpf !== '' ? $cpf : null,
            ),
        };
    }

    private function onlyDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?: '';
    }

    private function consumeWithPix(
        User $user,
        string $pessoaUuid,
        string $lancamentoItemUuid,
        ?float $pesoChegada,
        float $valorUtilizado,
        ?string $pixUuid,
        ?string $parametroConsumoUuid,
        float $taxaPercentual,
        float $valorTaxaBeneficiario,
        string $favorecidoNome,
        ?string $favorecidoDocumento,
    ): array {
        $pix = $pixUuid !== null
            ? $this->pessoaPixRepository->findActiveByUuidAndPessoaUuid($pixUuid, $pessoaUuid)
            : null;

        if ($pix === null) {
            throw ValidationException::withMessages([
                'pix_uuid' => ['A chave PIX informada não pertence ao parceiro autenticado ou está inativa.'],
            ]);
        }

        return $this->consumirLancamentosAction->execute(new ConsumoLancamentoData(
            lancamentoItemUuid: $lancamentoItemUuid,
            pesoChegada: $pesoChegada,
            valorUtilizado: $valorUtilizado,
            usuarioUuid: $user->uuid,
            beneficiarioUuid: $pessoaUuid,
            parametroAppConsumoPessoaUuid: $parametroConsumoUuid,
            taxaPercentualSnapshot: $taxaPercentual,
            valorTaxaBeneficiario: $valorTaxaBeneficiario,
            tipoPagamento: TipoPagamentoConsumo::PIX,
            pixUuid: $pix->uuid,
            pixTipoChave: $pix->tipo_chave,
            pixChave: $pix->chave,
            favorecidoNome: $favorecidoNome,
            favorecidoDocumento: $favorecidoDocumento,
        ));
    }

    private function consumeWithBankAccount(
        User $user,
        string $pessoaUuid,
        string $lancamentoItemUuid,
        ?float $pesoChegada,
        float $valorUtilizado,
        ?string $dadoBancarioUuid,
        ?string $parametroConsumoUuid,
        float $taxaPercentual,
        float $valorTaxaBeneficiario,
        string $favorecidoNome,
        ?string $favorecidoDocumento,
    ): array {
        $dadoBancario = $dadoBancarioUuid !== null
            ? $this->dadoBancarioRepository->findActiveByUuidAndPessoaUuid($dadoBancarioUuid, $pessoaUuid)
            : null;

        if ($dadoBancario === null) {
            throw ValidationException::withMessages([
                'dado_bancario_uuid' => ['A conta bancária informada não pertence ao parceiro autenticado ou está inativa.'],
            ]);
        }

        return $this->consumirLancamentosAction->execute(new ConsumoLancamentoData(
            lancamentoItemUuid: $lancamentoItemUuid,
            pesoChegada: $pesoChegada,
            valorUtilizado: $valorUtilizado,
            usuarioUuid: $user->uuid,
            beneficiarioUuid: $pessoaUuid,
            parametroAppConsumoPessoaUuid: $parametroConsumoUuid,
            taxaPercentualSnapshot: $taxaPercentual,
            valorTaxaBeneficiario: $valorTaxaBeneficiario,
            tipoPagamento: TipoPagamentoConsumo::DEPOSITO_CONTA,
            dadoBancarioUuid: $dadoBancario->uuid,
            bancoUuid: $dadoBancario->banco_uuid,
            agencia: $dadoBancario->agencia,
            conta: $dadoBancario->conta,
            tipoConta: $dadoBancario->tipo_conta,
            favorecidoNome: $favorecidoNome,
            favorecidoDocumento: $favorecidoDocumento,
        ));
    }

    private function resolveTaxa(ParametroAppConsumoPessoa|ParametroAppConsumoDefault $parametro): float
    {
        return round((float) $parametro->taxa, 2);
    }

    private function resolveMaxConsumptionsTotal(ParametroAppConsumoPessoa|ParametroAppConsumoDefault $parametro): ?int
    {
        return $parametro->max_consumos_total !== null ? (int) $parametro->max_consumos_total : null;
    }

    private function resolveMaxConsumptionsDay(?int $maxConsumptionsDay): ?int
    {
        return $maxConsumptionsDay !== null ? (int) $maxConsumptionsDay : null;
    }

    private function resolveValorUtilizado(object $documento, ?float $valorConsumo): float
    {
        $valorDocumento = round((float) ($documento->valor ?? 0), 2);
        $tipoDocumentoSigla = strtoupper(trim((string) ($documento->tipo_documento_sigla ?? '')));
        $isAdiantamento = $tipoDocumentoSigla === 'AD';

        if ($isAdiantamento) {
            if ($valorConsumo === null) {
                throw ValidationException::withMessages([
                    'valor_consumo' => ['O valor do consumo e obrigatorio quando o documento for adiantamento.'],
                ]);
            }

            $valorNormalizado = round($valorConsumo, 2);

            if ($valorNormalizado > $valorDocumento) {
                throw ValidationException::withMessages([
                    'valor_consumo' => ['O valor do consumo nao pode ser maior que o valor disponivel do documento.'],
                ]);
            }

            return $valorNormalizado;
        }

        if ($valorConsumo !== null) {
            throw ValidationException::withMessages([
                'valor_consumo' => ['O valor do consumo so deve ser informado quando o documento for adiantamento.'],
            ]);
        }

        return $valorDocumento;
    }

    private function assertConsumptionLimits(
        string $pessoaUuid,
        string $produtoUuid,
        ?int $maxConsumptionsTotal,
        ?int $maxConsumptionsDay,
    ): void {
        $queryByProduto = DB::table('lancamento.operacoes as op')
            ->join('lancamento.lancamento_item as li', 'li.uuid', '=', 'op.lancamento_item_uuid')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->where('op.beneficiario_uuid', $pessoaUuid)
            ->where('l.produto_uuid', $produtoUuid);

        if ($maxConsumptionsTotal !== null) {
            $total = (clone $queryByProduto)->count();

            if ($total >= $maxConsumptionsTotal) {
                throw ValidationException::withMessages([
                    'lancamento_item_uuid' => ['A quantidade máxima total de consumos para esse produto já foi atingida para o parceiro autenticado.'],
                ]);
            }
        }

        if ($maxConsumptionsDay !== null) {
            $totalDia = DB::table('lancamento.operacoes as op')
                ->where('op.beneficiario_uuid', $pessoaUuid)
                ->whereDate('op.data_utilizacao', today()->toDateString())
                ->count();

            if ($totalDia >= $maxConsumptionsDay) {
                throw ValidationException::withMessages([
                    'lancamento_item_uuid' => ['A quantidade máxima diária de consumos já foi atingida para o parceiro autenticado.'],
                ]);
            }
        }
    }
}
