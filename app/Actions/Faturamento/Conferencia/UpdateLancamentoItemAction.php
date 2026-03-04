<?php

namespace App\Actions\Faturamento\Conferencia;

use App\Enums\LancamentoStatus;
use App\Repositories\Faturamento\LancamentoItemRepository;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UpdateLancamentoItemAction
{
    public function __construct(private readonly LancamentoItemRepository $repository)
    {
    }

    public function execute(string $uuid, array $payload): array
    {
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

        $item = $this->repository->update($item, $itemData);

        $lancamentoData = array_intersect_key($payload, array_flip(['numero_doc']));
        if (!empty($lancamentoData)) {
            DB::table('faturamento.lancamento')
                ->where('uuid', $item->lancamento_uuid)
                ->update(array_merge($lancamentoData, ['updated_at' => now()]));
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
}
