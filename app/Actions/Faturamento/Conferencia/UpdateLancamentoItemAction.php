<?php

namespace App\Actions\Faturamento\Conferencia;

use App\Enums\LancamentoStatus;
use App\Repositories\Faturamento\ConferenciaLogRepository;
use App\Repositories\Faturamento\LancamentoItemRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UpdateLancamentoItemAction
{
    public function __construct(
        private readonly LancamentoItemRepository $repository,
        private readonly ConferenciaLogRepository $logRepository
    ) {
    }

    public function execute(string $uuid, array $payload): array
    {
        $usuarioUuid = $this->resolveUsuarioUuid();

        $item = $this->repository->findByUuidOrFail($uuid);

        if ((bool) $item->faturado_transportadora || $item->fatura_transportadora_uuid !== null) {
            throw new HttpException(422, 'Lancamento ja faturado.');
        }

        $hasOperacaoFaturada = DB::table('faturamento.operacoes')
            ->where('lancamento_item_uuid', $uuid)
            ->whereNotNull('fatura_uuid')
            ->exists();

        if ($hasOperacaoFaturada) {
            throw new HttpException(422, 'Lancamento ja faturado.');
        }

        if ($item->lancamento_status === LancamentoStatus::CANCELADO->value) {
            throw new HttpException(422, 'Lancamento cancelado nao pode ser alterado.');
        }

        $itemData = array_intersect_key($payload, array_flip([
            'transportadora_uuid',
            'peso_chegada',
            'valor',
        ]));

        $changes = [];
        foreach ($itemData as $field => $value) {
            $changes[$field] = [
                'before' => $item->$field,
                'after' => $value,
            ];
        }

        $item = $this->repository->update($item, $itemData);

        $lancamentoData = array_intersect_key($payload, array_flip(['numero_doc']));
        if (!empty($lancamentoData)) {
            $lancamentoAtual = DB::table('faturamento.lancamento')
                ->select(['numero_doc'])
                ->where('uuid', $item->lancamento_uuid)
                ->first();

            $beforeNumeroDoc = $lancamentoAtual?->numero_doc;
            $afterNumeroDoc = $lancamentoData['numero_doc'];
            $changes['numero_doc'] = ['before' => $beforeNumeroDoc, 'after' => $afterNumeroDoc];

            DB::table('faturamento.lancamento')
                ->where('uuid', $item->lancamento_uuid)
                ->update(array_merge($lancamentoData, ['updated_at' => now()]));
        }

        if (!empty($changes)) {
            $this->logRepository->create([
                'lancamento_item_uuid' => $uuid,
                'usuario_uuid' => $usuarioUuid,
                'acao' => 'EDITAR',
                'mudancas' => $changes,
            ]);
        }

        return [
            'data' => [
                'uuid' => $item->uuid,
                'valor' => number_format((float) $item->valor, 2, '.', ''),
                'data' => $item->data?->toDateString(),
                'peso_chegada' => $item->peso_chegada !== null ? number_format((float) $item->peso_chegada, 3, '.', '') : null,
                'lancamento_status' => $item->lancamento_status,
                'lancamento_beneficiario_status' => $item->lancamento_beneficiario_status,
                'conferido' => (bool) $item->conferido,
                'cnpj_cpf_beneficiario' => $item->cnpj_cpf_beneficiario,
                'empresa_uuid' => $item->empresa_uuid,
                'transportadora_uuid' => $item->transportadora_uuid,
                'tipo_documento_uuid' => $item->tipo_documento_uuid,
                'motivo_reprovacao_uuid' => $item->motivo_reprovacao_uuid,
                'faturado_transportadora' => (bool) $item->faturado_transportadora,
                'fatura_transportadora_uuid' => $item->fatura_transportadora_uuid,
                'valor_taxa_posto_transp' => $item->valor_taxa_posto_transp !== null ? number_format((float) $item->valor_taxa_posto_transp, 2, '.', '') : null,
                'valor_taxa_transportadora' => $item->valor_taxa_transportadora !== null ? number_format((float) $item->valor_taxa_transportadora, 2, '.', '') : null,
            ],
        ];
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
