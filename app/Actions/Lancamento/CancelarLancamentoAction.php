<?php

namespace App\Actions\Lancamento;

use App\Enums\LancamentoStatus;
use App\Repositories\Faturamento\ConferenciaLogRepository;
use App\Repositories\Lancamento\LancamentoItemRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CancelarLancamentoAction
{
    public function __construct(
        private readonly LancamentoItemRepository $lancamentoItemRepository,
        private readonly ConferenciaLogRepository $logRepository,
    ) {
    }

    public function execute(string $lancamentoItemUuid, ?string $motivoReprovacaoUuid = null): array
    {
        $usuarioUuid = $this->resolveUsuarioUuid();
        $lancamento = $this->lancamentoItemRepository->findConferenciaStateByUuid($lancamentoItemUuid);
        $motivoReprovacaoPersistido = $motivoReprovacaoUuid;

        if (! $lancamento) {
            throw new HttpException(404, 'Lancamento nao encontrado.');
        }

        if ($lancamento->lancamento_status === LancamentoStatus::CANCELADO->value) {
            throw new HttpException(422, 'Lancamento ja cancelado.');
        }

        if ((bool) $lancamento->conferido) {
            throw new HttpException(422, 'Lancamento ja conferido.');
        }

        if ($lancamento->lancamento_status !== LancamentoStatus::LANCADO->value) {
            throw new HttpException(422, 'Status atual nao permite cancelamento.');
        }

        DB::transaction(function () use ($lancamentoItemUuid, $lancamento, $usuarioUuid, $motivoReprovacaoUuid, &$motivoReprovacaoPersistido): void {
            $updated = $this->lancamentoItemRepository->updateConferenciaByUuidAndStatus(
                $lancamentoItemUuid,
                [LancamentoStatus::LANCADO->value],
                [
                    'lancamento_status' => LancamentoStatus::CANCELADO->value,
                    'data_aprovacao' => null,
                    'motivo_reprovacao_uuid' => $motivoReprovacaoUuid,
                    'updated_at' => now(),
                ]
            );

            if ($updated === 0) {
                throw new HttpException(409, 'Lancamento nao foi atualizado.');
            }

            $lancamentoAtualizado = $this->lancamentoItemRepository->findConferenciaStateByUuid($lancamentoItemUuid);

            if (! $lancamentoAtualizado) {
                throw new HttpException(409, 'Lancamento nao foi atualizado.');
            }

            $motivoReprovacaoPersistido = $lancamentoAtualizado->motivo_reprovacao_uuid;

            $this->logRepository->create([
                'lancamento_item_uuid' => $lancamentoItemUuid,
                'usuario_uuid' => $usuarioUuid,
                'acao' => 'C',
                'mudancas' => [
                    'lancamento_status' => [
                        'before' => $lancamento->lancamento_status,
                        'after' => LancamentoStatus::CANCELADO->value,
                    ],
                    'data_aprovacao' => [
                        'before' => $lancamento->data_aprovacao,
                        'after' => null,
                    ],
                    'motivo_reprovacao_uuid' => [
                        'before' => $lancamento->motivo_reprovacao_uuid,
                        'after' => $motivoReprovacaoPersistido,
                    ],
                ],
            ]);
        });

        return [
            'sucesso' => 'Lancamento cancelado com sucesso!',
            'motivo_reprovacao_uuid' => $motivoReprovacaoPersistido,
        ];
    }

    private function resolveUsuarioUuid(): string
    {
        $authUser = Auth::guard('api')->user() ?? Auth::user();
        $usuarioUuid = $authUser?->uuid;

        if (! is_string($usuarioUuid) || $usuarioUuid === '') {
            throw new HttpException(403, 'Usuario nao autenticado.');
        }

        return $usuarioUuid;
    }
}
