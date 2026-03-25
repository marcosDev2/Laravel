<?php

namespace App\Actions\Faturamento\Conferencia;

use App\Enums\LancamentoStatus;
use App\Repositories\Lancamento\LancamentoItemRepository;
use App\Repositories\Lancamento\OperacaoRepository;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ConferirLancamentoAction
{
    public function __construct(
        private readonly LancamentoItemRepository $lancamentoItemRepository,
        private readonly OperacaoRepository $operacaoRepository
    ) {
    }

    public function execute(string $uuid, string $status, ?string $motivoUuid): array
    {
        $lancamento = $this->lancamentoItemRepository->findConferenciaStateByUuid($uuid);

        if (! $lancamento) {
            abort(404, 'Lancamento nao encontrado.');
        }

        if ((bool) $lancamento->faturado_transportadora || $lancamento->fatura_transportadora_uuid !== null) {
            throw new HttpException(422, 'Lancamento ja faturado.');
        }

        $hasOperacaoFaturada = $this->operacaoRepository->hasFaturadaByLancamentoItemUuid($uuid);

        if ($hasOperacaoFaturada) {
            throw new HttpException(422, 'Lancamento ja faturado.');
        }

        if ($lancamento->lancamento_status === LancamentoStatus::CANCELADO->value) {
            throw new HttpException(422, 'Lancamento cancelado nao pode ser conferido.');
        }

        $allowed = [
            LancamentoStatus::LANCADO->value,
            LancamentoStatus::APROVADO->value,
            LancamentoStatus::REPROVADO->value,
        ];

        if (! in_array($lancamento->lancamento_status, $allowed, true)) {
            throw new HttpException(422, 'Status atual nao permite conferencia.');
        }

        $updated = $this->lancamentoItemRepository->updateConferenciaByUuidAndStatus($uuid, $allowed, [
            'lancamento_status' => $status,
            'data_aprovacao' => $status === LancamentoStatus::APROVADO->value ? now() : null,
            'motivo_reprovacao_uuid' => $status === LancamentoStatus::REPROVADO->value ? $motivoUuid : null,
            'conferido' => true,
            'updated_at' => now(),
        ]);

        if ($updated === 0) {
            throw new HttpException(409, 'Lancamento nao foi atualizado.');
        }

        return ['sucesso' => 'Lancamento conferido com sucesso!'];
    }
}
