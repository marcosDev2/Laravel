<?php

namespace App\Actions\Faturamento\Conferencia;

use App\Enums\LancamentoStatus;
use App\Repositories\Faturamento\ConferenciaLogRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RejectLancamentoAction
{
    public function __construct(private readonly ConferenciaLogRepository $logRepository)
    {
    }

    public function execute(string $uuid, ?string $motivoUuid): array
    {
        $usuarioUuid = $this->resolveUsuarioUuid();

        $lancamento = DB::table('faturamento.lancamento_item')
            ->select([
                'lancamento_status',
                'faturado_transportadora',
                'fatura_transportadora_uuid',
                'motivo_reprovacao_uuid',
                'conferido',
                'data_aprovacao',
            ])
            ->where('uuid', $uuid)
            ->first();

        if (! $lancamento) {
            abort(404, 'Lancamento nao encontrado.');
        }

        if ((bool) $lancamento->faturado_transportadora || $lancamento->fatura_transportadora_uuid !== null) {
            throw new HttpException(422, 'Lancamento ja faturado.');
        }

        $hasOperacaoFaturada = DB::table('faturamento.operacoes')
            ->where('lancamento_item_uuid', $uuid)
            ->where(function ($query) {
                $query->where('faturado', true)
                    ->orWhereNotNull('fatura_uuid');
            })
            ->exists();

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

        $updated = DB::table('faturamento.lancamento_item')
            ->where('uuid', $uuid)
            ->whereIn('lancamento_status', $allowed)
            ->update([
                'lancamento_status' => LancamentoStatus::REPROVADO->value,
                'data_aprovacao' => null,
                'motivo_reprovacao_uuid' => $motivoUuid,
                'conferido' => true,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            throw new HttpException(409, 'Lancamento nao foi atualizado.');
        }

        $this->logRepository->create([
            'lancamento_item_uuid' => $uuid,
            'usuario_uuid' => $usuarioUuid,
            'acao' => 'REPROVAR',
            'mudancas' => [
                'lancamento_status' => ['before' => $lancamento->lancamento_status, 'after' => LancamentoStatus::REPROVADO->value],
                'motivo_reprovacao_uuid' => ['before' => $lancamento->motivo_reprovacao_uuid, 'after' => $motivoUuid],
                'conferido' => ['before' => (bool) $lancamento->conferido, 'after' => true],
                'data_aprovacao' => ['before' => $lancamento->data_aprovacao, 'after' => null],
            ],
        ]);

        return ['sucesso' => 'Lancamento conferido com sucesso!'];
    }

    private function resolveUsuarioUuid(): string
    {
        $authUser = Auth::guard('api')->user() ?? Auth::user();
        $usuarioUuid = $authUser?->uuid;

        if (! $usuarioUuid) {
            throw new HttpException(403, 'Usuario nao autenticado.');
        }

        return $usuarioUuid;
    }
}
