<?php

namespace App\Repositories\Protocolo;

use App\Models\Protocolo\DespachoProtocolo;
use App\Models\Protocolo\Lote;
use App\Models\Protocolo\Protocolo;
use App\Models\Protocolo\ProtocoloLancamento;
use App\Models\Protocolo\RecepcaoProtocolo;
use Illuminate\Pagination\LengthAwarePaginator;

class ProtocoloRepository
{
    public function paginateLotes(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = Lote::query()->withCount(['protocolos as total_protocolos']);

        if (! empty($params['search'])) {
            $search = trim((string) $params['search']);

            if ($search !== '') {
                $query->where('codigo', 'ilike', '%' . $search . '%');
            }
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = Protocolo::query()
            ->with(['lote', 'recepcaoProtocolo', 'despachoProtocolo'])
            ->withCount(['lancamentos as total_lancamentos']);

        if (!empty($params['search'])) {
            $search = trim((string) $params['search']);

            if ($search !== '') {
                $query->where(function ($inner) use ($search) {
                    $inner->where('codigo', 'ilike', '%' . $search . '%')
                        ->orWhere('barcode', 'ilike', '%' . $search . '%');
                });
            }
        }

        foreach (['lote_uuid', 'barcode'] as $field) {
            if (!empty($params[$field])) {
                $query->where($field, trim((string) $params[$field]));
            }
        }

        if (! empty($params['status'])) {
            $statuses = is_array($params['status']) ? $params['status'] : [$params['status']];
            $query->whereIn('status', array_map(static fn ($status) => strtoupper(trim((string) $status)), $statuses));
        }

        $paginator = $query->orderByDesc('created_at')->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(fn (Protocolo $protocolo) => $this->formatProtocolList($protocolo))
        );

        return $paginator;
    }

    public function findLoteByUuidOrFail(string $uuid): Lote
    {
        return Lote::query()
            ->withCount(['protocolos as total_protocolos'])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findLoteByUuid(string $uuid): ?Lote
    {
        return Lote::query()->where('uuid', $uuid)->first();
    }

    public function findLoteByCodigo(string $codigo): ?Lote
    {
        return Lote::query()
            ->whereRaw('upper(codigo) = ?', [strtoupper(trim($codigo))])
            ->first();
    }

    public function existsLoteByCodigo(string $codigo, ?string $ignoreUuid = null): bool
    {
        $query = Lote::query()->whereRaw('upper(codigo) = ?', [strtoupper(trim($codigo))]);

        if ($ignoreUuid !== null && $ignoreUuid !== '') {
            $query->where('uuid', '<>', $ignoreUuid);
        }

        return $query->exists();
    }

    public function findByUuidOrFail(string $uuid): Protocolo
    {
        return Protocolo::query()
            ->with(['lote', 'recepcaoProtocolo', 'despachoProtocolo', 'lancamentos'])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findByUuid(string $uuid): ?Protocolo
    {
        return Protocolo::query()->where('uuid', $uuid)->first();
    }

    public function createLote(array $data): Lote
    {
        return Lote::query()->create($data);
    }

    public function updateLote(Lote $lote, array $data): Lote
    {
        $lote->fill($data);
        $lote->save();

        return $lote->refresh();
    }

    public function deleteLote(Lote $lote): void
    {
        $lote->delete();
    }

    public function createProtocolo(array $data): Protocolo
    {
        return Protocolo::query()->create($data);
    }

    public function updateProtocolo(Protocolo $protocolo, array $data): Protocolo
    {
        $protocolo->fill($data);
        $protocolo->save();

        return $protocolo->refresh();
    }

    public function deleteProtocolo(Protocolo $protocolo): void
    {
        $protocolo->delete();
    }

    public function createProtocoloLancamento(array $data): ProtocoloLancamento
    {
        return ProtocoloLancamento::query()->create($data);
    }

    public function updateProtocoloLancamento(ProtocoloLancamento $lancamento, array $data): ProtocoloLancamento
    {
        $lancamento->fill($data);
        $lancamento->save();

        return $lancamento->refresh();
    }

    public function createRecepcaoProtocolo(array $data): RecepcaoProtocolo
    {
        return RecepcaoProtocolo::query()->create($data);
    }

    public function updateOrCreateRecepcaoProtocolo(string $protocoloUuid, array $data): RecepcaoProtocolo
    {
        return RecepcaoProtocolo::query()->updateOrCreate(
            ['protocolo_uuid' => $protocoloUuid],
            $data,
        );
    }

    public function updateRecepcaoProtocolo(RecepcaoProtocolo $recepcao, array $data): RecepcaoProtocolo
    {
        $recepcao->fill($data);
        $recepcao->save();

        return $recepcao->refresh();
    }

    public function createDespachoProtocolo(array $data): DespachoProtocolo
    {
        return DespachoProtocolo::query()->create($data);
    }

    public function updateDespachoProtocolo(DespachoProtocolo $despacho, array $data): DespachoProtocolo
    {
        $despacho->fill($data);
        $despacho->save();

        return $despacho->refresh();
    }

    private function formatProtocolList(Protocolo $protocol): array
    {
        $protocol->loadMissing(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo']);

        return [
            'uuid' => $protocol->uuid,
            'codigo' => $protocol->codigo,
            'lote_codigo' => $protocol->lote?->codigo,
            'barcode' => $protocol->barcode,
            'remetente' => $protocol->remetente?->nome ?? data_get($protocol->dados_envio, 'remetente') ?? $protocol->recepcaoProtocolo?->nome_entregador,
            'dados_envio' => $protocol->dados_envio ?? [],
            'identificado' => (bool) $protocol->identificado,
            'status' => $protocol->status,
            'transportadora' => $protocol->transportadora?->pessoa?->nome ?? $protocol->transportadora_uuid,
            'quantidade_documentos' => $protocol->quantidade_documentos,
            'observacoes' => $protocol->observacoes,
            'criado_em' => optional($protocol->created_at)?->toDateTimeString(),
            'chegou_em' => optional($protocol->chegou_em)?->toDateTimeString(),
            'enviado_em' => optional($protocol->enviado_em)?->toDateTimeString(),
            'recepcionado_em' => optional($protocol->recepcionado_em)?->toDateTimeString(),
            'triado_em' => optional($protocol->triado_em)?->toDateTimeString(),
            'expedido_em' => optional($protocol->expedido_em)?->toDateTimeString(),
            'finalizado_em' => optional($protocol->finalizado_em)?->toDateTimeString(),
            'cancelado_em' => optional($protocol->cancelado_em)?->toDateTimeString(),
        ];
    }
}
