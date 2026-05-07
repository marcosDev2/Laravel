<?php

namespace App\Actions\Lancamento\Estorno;

use App\Actions\Lancamento\Anexos\PrefixLancamentoAnexosAsEstornadosAction;
use App\Enums\LancamentoBeneficiarioStatus;
use App\Enums\LancamentoStatus;
use App\Models\Lancamento\EstornoToken;
use App\Repositories\Lancamento\Ciot\CiotEstornoRepository;
use App\Repositories\Lancamento\EstornoLogRepository;
use App\Repositories\Lancamento\EstornoTokenRepository;
use App\Repositories\Lancamento\LancamentoItemRepository;
use App\Services\WhatsApp\EstornoTokenNotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class ConfirmarEstornoTokenAction
{
    private const PRODUTO_CIOT = 'CIOT';

    public function __construct(
        private readonly CiotEstornoRepository $ciotRepository,
        private readonly EstornoTokenRepository $tokenRepository,
        private readonly LancamentoItemRepository $itemRepository,
        private readonly EstornoLogRepository $logRepository,
        private readonly PrefixLancamentoAnexosAsEstornadosAction $prefixAnexosAction,
        private readonly EstornoTokenNotificationService $notificationService,
    ) {
    }

    /**
     * @param  array{produto:string,operacao_uuid:string,token:string,motivo:string}  $payload
     * @return array{message:string}
     */
    public function execute(array $payload, string $postoPessoaUuid, ?string $usuarioUuid): array
    {
        $produto = strtoupper(trim($payload['produto']));

        if ($produto !== self::PRODUTO_CIOT) {
            throw new HttpException(422, 'Produto indisponivel para estorno');
        }

        $tokenRecord = $this->resolveValidToken($payload, $postoPessoaUuid, $produto);
        $operacao = $this->ciotRepository->findOperacaoByUuidForPosto($payload['operacao_uuid'], $postoPessoaUuid);

        if ($operacao === null) {
            throw new HttpException(422, 'Operação não encontrada para o estorno!');
        }

        $this->assertNotFaturado($operacao);
        $this->assertStatusPermitido($operacao);

        DB::transaction(function () use ($payload, $usuarioUuid, $operacao, $tokenRecord, $produto): void {
            $this->applyReversao($operacao);

            $this->logRepository->create([
                'token_uuid' => $tokenRecord->uuid,
                'operacao_uuid' => $operacao->operacao_uuid,
                'lancamento_item_uuid' => $operacao->lancamento_item_uuid,
                'lancamento_uuid' => $operacao->lancamento_uuid,
                'posto_pessoa_uuid' => $operacao->posto_pessoa_uuid,
                'usuario_uuid' => $usuarioUuid,
                'produto_codigo' => $produto,
                'motivo' => $payload['motivo'],
                // TODO: preencher snapshot contabil quando existir vinculo contabil no fluxo atual.
                'contabil' => null,
                'lancamento' => $this->lancamentoSnapshot($operacao),
                'operacao' => $this->operacaoSnapshot($operacao),
                'estornado_em' => now(),
            ]);

            $this->ciotRepository->deleteOperacaoByUuid($operacao->operacao_uuid);
            $this->tokenRepository->markConsumed($tokenRecord, $usuarioUuid);
        });

        $this->runAsyncLikeSideEffects($operacao);

        return [
            'message' => 'Estorno realizado com sucesso',
        ];
    }

    /**
     * @param  array{produto:string,operacao_uuid:string,token:string,motivo:string}  $payload
     */
    private function resolveValidToken(array $payload, string $postoPessoaUuid, string $produto): EstornoToken
    {
        $tokenRecord = $this->tokenRepository->latestActiveForOperacao($payload['operacao_uuid'], $postoPessoaUuid, $produto);

        if ($tokenRecord === null) {
            throw new HttpException(422, 'Nenhum token encontrado');
        }

        if ($tokenRecord->expires_at === null || $tokenRecord->expires_at->isPast()) {
            throw new HttpException(422, 'Nenhum token encontrado');
        }

        if (! hash_equals((string) $tokenRecord->token_hash, hash('sha256', strtoupper(trim($payload['token']))))) {
            $invalidate = ((int) $tokenRecord->attempts + 1) >= (int) $tokenRecord->max_attempts;
            $this->tokenRepository->incrementAttempts($tokenRecord, $invalidate);

            throw new HttpException(422, 'Nenhum token encontrado');
        }

        return $tokenRecord;
    }

    private function assertNotFaturado(object $operacao): void
    {
        if ((bool) $operacao->faturado || $operacao->fatura_uuid !== null || (bool) $operacao->faturado_transportadora || $operacao->fatura_transportadora_uuid !== null) {
            throw new HttpException(422, 'Documento já faturado!');
        }
    }

    private function assertStatusPermitido(object $operacao): void
    {
        if (! in_array((string) $operacao->lancamento_status, [LancamentoStatus::APROVADO->value, LancamentoStatus::DIGITALIZACAO->value, LancamentoStatus::LANCADO->value], true)) {
            throw new HttpException(422, 'Lancamento nao esta aprovado para estorno');
        }

        if (! in_array((string) $operacao->lancamento_beneficiario_status, [LancamentoBeneficiarioStatus::UTILIZADO->value, LancamentoBeneficiarioStatus::PARCIALMENTE_UTILIZADO->value], true)) {
            throw new HttpException(422, 'Status lancamento posto errado');
        }
    }

    private function applyReversao(object $operacao): void
    {
        $isSaldo = strtoupper(trim((string) $operacao->tipo_documento_sigla)) === 'SD';

        $remainingValorPago = $this->ciotRepository->remainingValorPagoByLancamentoItemUuid((string) $operacao->lancamento_item_uuid);
        $remainingValorPago = max(0, $remainingValorPago - (float) $operacao->valor_utilizado);
        $valorOriginal = (float) $operacao->lancamento_valor;
        $valorDisponivel = max(0, $valorOriginal - $remainingValorPago);

        $update = [
            'lancamento_status' => LancamentoStatus::PRE_LANCADO->value,
            'lancamento_beneficiario_status' => LancamentoBeneficiarioStatus::DISPONIVEL->value,
            'saldo_residual' => $isSaldo ? $valorOriginal : $valorDisponivel,
            'conferido' => false,
            'data_aprovacao' => null,
            'updated_at' => now(),
        ];

        if ($isSaldo) {
            $update['peso_chegada'] = null;
            $update['valor_taxa_transportadora'] = $operacao->valor_taxa_transportadora;
        }

        $this->itemRepository->updateConferenciaByUuidAndStatus(
            (string) $operacao->lancamento_item_uuid,
            [LancamentoStatus::APROVADO->value, LancamentoStatus::DIGITALIZACAO->value, LancamentoStatus::LANCADO->value],
            $update,
        );
    }

    private function runAsyncLikeSideEffects(object $operacao): void
    {
        try {
            $this->prefixAnexosAction->execute((string) $operacao->lancamento_uuid);
        } catch (Throwable $exception) {
            Log::warning('Falha ao prefixar anexos apos estorno CIOT.', [
                'lancamento_uuid' => $operacao->lancamento_uuid,
                'operacao_uuid' => $operacao->operacao_uuid,
                'error' => $exception->getMessage(),
            ]);
        }

        if (! filled($operacao->telefone_beneficiado)) {
            return;
        }

        try {
            $this->notificationService->sendCiotEstornoSuccess(
                (string) $operacao->telefone_beneficiado,
                (string) $operacao->posto_nome,
                (string) $operacao->numero_doc,
                (float) $operacao->valor_utilizado,
            );
        } catch (Throwable $exception) {
            Log::warning('Falha ao enviar WhatsApp de sucesso do estorno CIOT.', [
                'lancamento_uuid' => $operacao->lancamento_uuid,
                'operacao_uuid' => $operacao->operacao_uuid,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function lancamentoSnapshot(object $operacao): array
    {
        return [
            'lancamento_uuid' => (string) $operacao->lancamento_uuid,
            'lancamento_item_uuid' => (string) $operacao->lancamento_item_uuid,
            'numero_doc' => (string) $operacao->numero_doc,
            'tipo_documento_nome' => (string) $operacao->tipo_documento_nome,
            'tipo_documento_sigla' => (string) $operacao->tipo_documento_sigla,
            'valor' => (float) $operacao->lancamento_valor,
            'saldo_residual' => (float) $operacao->saldo_residual,
            'peso_chegada' => $operacao->peso_chegada !== null ? (float) $operacao->peso_chegada : null,
            'lancamento_status' => (string) $operacao->lancamento_status,
            'lancamento_beneficiario_status' => (string) $operacao->lancamento_beneficiario_status,
            'valor_taxa_transportadora' => (float) $operacao->valor_taxa_transportadora,
        ];
    }

    private function operacaoSnapshot(object $operacao): array
    {
        return [
            'operacao_uuid' => (string) $operacao->operacao_uuid,
            'produto_codigo' => (string) $operacao->produto_codigo,
            'valor_utilizado' => (float) $operacao->valor_utilizado,
            'valor_taxa_beneficiario' => (float) $operacao->valor_taxa_beneficiario,
            'data_utilizacao' => (string) $operacao->data_utilizacao,
            'posto_nome' => (string) $operacao->posto_nome,
            'telefone_beneficiado' => (string) ($operacao->telefone_beneficiado ?? ''),
        ];
    }
}
