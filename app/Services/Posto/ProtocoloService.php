<?php

namespace App\Services\Posto;

use App\Models\Protocolo\Protocolo;
use App\Repositories\Faturamento\LancamentoItemRepository as PostoLancamentoItemRepository;
use App\Repositories\Lancamento\ConsultaLancamentoRepository;
use App\Repositories\Protocolo\ProtocoloRepository;
use App\Services\Protocolo\BarcodeService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProtocoloService
{
    public function __construct(
        private readonly ConsultaLancamentoRepository $consultaLancamentoRepository,
        private readonly PostoLancamentoItemRepository $lancamentoItemRepository,
        private readonly ProtocoloRepository $protocoloRepository,
        private readonly BarcodeService $barcodeService,
    ) {
    }

    public function list(array $filters, string $postoPessoaUuid): LengthAwarePaginator
    {
        $perPage = max(1, min(100, (int) ($filters['per_page'] ?? 15)));
        $page = max(1, (int) ($filters['page'] ?? 1));

        $query = Protocolo::query()
            ->with(['lote', 'transportadora.pessoa', 'recepcaoProtocolo'])
            ->whereRaw("coalesce(dados_envio->'posto'->>'posto_pessoa_uuid', '') = ?", [$postoPessoaUuid]);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);

            if ($search !== '') {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('codigo', 'ilike', '%' . $search . '%')
                        ->orWhere('barcode', 'ilike', '%' . $search . '%')
                        ->orWhere('observacoes', 'ilike', '%' . $search . '%');
                });
            }
        }

        $paginator = $query->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);

        $paginator->setCollection(
            $paginator->getCollection()->map(fn (Protocolo $protocolo) => $this->formatProtocolListItem($protocolo))
        );

        return $paginator;
    }

    public function resumo(array $filters, string $postoPessoaUuid): array
    {
        $protocolos = Protocolo::query()
            ->whereRaw("coalesce(dados_envio->'posto'->>'posto_pessoa_uuid', '') = ?", [$postoPessoaUuid])
            ->get();

        $summary = [
            'total_protocolos' => $protocolos->count(),
            'total_documentos' => 0,
            'por_status' => [
                'Em aberto' => 0,
                'Enviado' => 0,
                'Chegou na APROMS' => 0,
                'Finalizado' => 0,
            ],
        ];

        foreach ($protocolos as $protocolo) {
            $item = $this->formatProtocolListItem($protocolo);
            $summary['total_documentos'] += (int) $item['quantidade_documentos'];
            $summary['por_status'][$item['status']]++;
        }

        return ['data' => $summary];
    }

    public function createItems(array $filters, string $postoPessoaUuid): LengthAwarePaginator
    {
        $perPage = max(1, min(100, (int) ($filters['per_page'] ?? 15)));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $selectedItemUuids = [];

        if (! empty($filters['protocolo_uuid'])) {
            $selectedItemUuids = $this->selectedItemUuidsForProtocol(
                $this->findProtocolOrFail((string) $filters['protocolo_uuid'], $postoPessoaUuid)
            );
        }

        $paginator = $this->consultaLancamentoRepository->paginate($filters, $postoPessoaUuid, $page, $perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(fn (object $row) => $this->formatCreateItem($row, $selectedItemUuids))
        );

        return $paginator;
    }

    public function show(string $uuid, string $postoPessoaUuid): array
    {
        $protocol = $this->findProtocolOrFail($uuid, $postoPessoaUuid);

        return ['data' => $this->formatProtocolDetail($protocol)];
    }

    public function saveOpen(string $postoPessoaUuid, string $usuarioUuid, array $payload, ?string $uuid = null): array
    {
        [$uuids, $selected] = $this->selectedRowsForPayload($payload, $postoPessoaUuid);

        if ($selected === []) {
            return ['data' => null];
        }

        $protocol = $uuid !== null ? $this->findProtocolOrFail($uuid, $postoPessoaUuid) : null;

        if ($protocol !== null) {
            $this->ensureOpenProtocol($protocol);
        }

        $postoNome = $this->resolvePostoNome($postoPessoaUuid, $payload);

        $protocol = DB::transaction(function () use ($protocol, $selected, $postoPessoaUuid, $usuarioUuid, $payload, $postoNome, $uuids) {
            $protocol = $this->persistPostoProtocol($protocol, $selected, $postoPessoaUuid, $usuarioUuid, $payload, true, $postoNome, $uuids, 'ABERTO');
            $this->replaceProtocolLancamentos($protocol, $selected);

            return $protocol->fresh(['lote', 'transportadora', 'recepcaoProtocolo', 'lancamentos']);
        });

        return ['data' => $this->formatProtocolDetail($protocol)];
    }

    public function finalize(string $postoPessoaUuid, string $usuarioUuid, array $payload, bool $identificado): array
    {
        [$uuids, $selected] = $this->selectedRowsForPayload($payload, $postoPessoaUuid);

        if ($selected === []) {
            return ['data' => null];
        }

        $protocol = ! empty($payload['protocolo_uuid'])
            ? $this->findProtocolOrFail((string) $payload['protocolo_uuid'], $postoPessoaUuid)
            : null;

        if ($protocol !== null) {
            $this->ensureOpenProtocol($protocol);
        }

        $postoNome = $this->resolvePostoNome($postoPessoaUuid, $payload);

        $protocol = DB::transaction(function () use ($protocol, $selected, $postoPessoaUuid, $usuarioUuid, $payload, $identificado, $postoNome, $uuids) {
            $protocol = $this->persistPostoProtocol($protocol, $selected, $postoPessoaUuid, $usuarioUuid, $payload, $identificado, $postoNome, $uuids, 'PRE_TRIAGEM');
            $this->replaceProtocolLancamentos($protocol, $selected);

            return $protocol->fresh(['lote', 'transportadora', 'recepcaoProtocolo', 'lancamentos']);
        });

        return ['data' => $this->formatProtocolDetail($protocol)];
    }

    private function selectedRowsForPayload(array $payload, string $postoPessoaUuid): array
    {
        $uuids = array_values(array_unique(array_map('strval', $payload['uuids'] ?? [])));
        $selected = [];

        foreach ($uuids as $uuid) {
            $row = $this->lancamentoItemRepository->findForPostoEdicaoByUuid($uuid, $postoPessoaUuid);

            if ($row === null) {
                abort(404, 'Lançamento não encontrado para o contexto do posto.');
            }

            $selected[] = $row;
        }

        return [$uuids, $selected];
    }

    private function resolvePostoNome(string $postoPessoaUuid, array $payload): string
    {
        $posto = DB::table('crm.pessoa')->where('uuid', $postoPessoaUuid)->first();

        return $posto?->nome ?? $payload['remetente'] ?? 'POSTO';
    }

    private function persistPostoProtocol(?Protocolo $protocol, array $selected, string $postoPessoaUuid, string $usuarioUuid, array $payload, bool $identificado, string $postoNome, array $uuids, string $status): Protocolo
    {
        $attributes = [
            'status' => $status,
            'identificado' => $identificado,
            'dados_envio' => [
                'posto' => [
                    'posto_pessoa_uuid' => $postoPessoaUuid,
                    'posto_nome' => $postoNome,
                    'remetente' => $payload['remetente'] ?? $postoNome,
                    'observacoes' => $payload['observacoes'] ?? null,
                    'identificado' => $identificado,
                    'uuids' => $uuids,
                    'documentos' => array_map(fn (object $row): array => $this->formatPostoDocument($row), $selected),
                ],
            ],
            'transportadora_uuid' => $payload['transportadora_uuid'] ?? $selected[0]->transportadora_uuid ?? null,
            'quantidade_documentos' => count($selected),
            'funcionario_responsavel_uuid' => $usuarioUuid,
            'observacoes' => $payload['observacoes'] ?? null,
        ];

        if ($protocol === null) {
            $lote = $this->protocoloRepository->createLote([
                'codigo' => 'POSTO-' . Str::upper(Str::substr((string) Str::uuid(), 0, 8)),
            ]);

            $protocol = $this->protocoloRepository->createProtocolo(array_merge($attributes, [
                'lote_uuid' => $lote->uuid,
                'codigo' => null,
                'barcode' => null,
                'data_criacao' => now(),
            ]))->fresh();
        } else {
            $protocol = $this->protocoloRepository->updateProtocolo($protocol, $attributes);
        }

        if ($protocol->codigo === null || $protocol->barcode === null) {
            $protocol = $this->protocoloRepository->updateProtocolo($protocol, [
                'codigo' => sprintf('PROTO-%06d', $protocol->numero_sequencial),
                'barcode' => $this->barcodeService->generate($protocol->numero_sequencial),
            ]);
        }

        return $protocol;
    }

    private function formatPostoDocument(object $row): array
    {
        return [
            'uuid' => $row->uuid,
            'numero_doc' => $row->numero_doc,
            'produto_nome' => $row->produto_nome,
            'tipo_documento_descricao' => $row->tipo_documento_nome,
            'data' => Carbon::parse($row->data)->toDateTimeString(),
            'lancamento_status' => $row->lancamento_status,
            'valor' => (float) $row->valor,
            'transportadora_uuid' => $row->transportadora_uuid,
        ];
    }

    private function replaceProtocolLancamentos(Protocolo $protocol, array $selected): void
    {
        DB::table('protocolo.protocolo_lancamento')
            ->where('protocolo_uuid', $protocol->uuid)
            ->delete();

        foreach ($selected as $row) {
            $this->protocoloRepository->createProtocoloLancamento([
                'protocolo_uuid' => $protocol->uuid,
                'lancamento_uuid' => $row->lancamento_uuid,
                'produto_servicos_uuid' => $row->produto_uuid,
                'conferido' => false,
                'data_conferido' => null,
                'status_conferencia' => null,
                'justificativa_rejeicao' => null,
                'usuario_conferente_uuid' => null,
                'observacao' => null,
                'adicionado_manualmente' => false,
                'pre_expedicao' => true,
                'existe' => true,
                'expedicao_aproms' => false,
            ]);
        }
    }

    private function ensureOpenProtocol(Protocolo $protocol): void
    {
        if ($protocol->status !== 'ABERTO') {
            abort(409, 'Somente protocolos em aberto podem ser alterados.');
        }
    }

    private function selectedItemUuidsForProtocol(Protocolo $protocol): array
    {
        $lancamentoUuids = $protocol->lancamentos()->pluck('lancamento_uuid')->all();

        if ($lancamentoUuids === []) {
            return [];
        }

        return DB::table('lancamento.lancamento_item')
            ->whereIn('lancamento_uuid', $lancamentoUuids)
            ->pluck('uuid')
            ->map(static fn ($uuid): string => (string) $uuid)
            ->all();
    }

    private function findProtocolOrFail(string $uuid, string $postoPessoaUuid): Protocolo
    {
        $protocol = Protocolo::query()
            ->with(['lote', 'transportadora.pessoa', 'recepcaoProtocolo', 'lancamentos'])
            ->where('uuid', $uuid)
            ->whereRaw("coalesce(dados_envio->'posto'->>'posto_pessoa_uuid', '') = ?", [$postoPessoaUuid])
            ->first();

        if (! $protocol) {
            abort(404, 'Protocolo nao encontrado.');
        }

        return $protocol;
    }

    private function formatCreateItem(object $row, array $selectedItemUuids = []): array
    {
        return [
            'uuid' => $row->lancamento_uuid,
            'produto_nome' => $row->produto_nome,
            'numero_doc' => $row->numero_doc,
            'tipo_documento_descricao' => $row->tipo_documento_nome,
            'data' => Carbon::parse($row->data_lancamento)->toDateTimeString(),
            'lancamento_status' => $row->lancamento_status,
            'valor' => (float) $row->valor,
            'selecionado' => in_array($row->lancamento_uuid, $selectedItemUuids, true),
        ];
    }

    private function formatProtocolListItem(Protocolo $protocol): array
    {
        $documents = data_get($protocol->dados_envio, 'posto.documentos', []);

        return [
            'uuid' => $protocol->uuid,
            'codigo' => $protocol->codigo,
            'data_emissao' => optional($protocol->data_criacao ?? $protocol->created_at)?->toDateTimeString(),
            'quantidade_documentos' => is_array($documents) ? count($documents) : (int) ($protocol->quantidade_documentos ?? 0),
            'status' => $this->mapStatus($protocol->status),
            'remetente' => data_get($protocol->dados_envio, 'posto.remetente'),
            'transportadora' => $protocol->transportadora?->pessoa?->nome ?? $protocol->transportadora_uuid,
            'observacoes' => $protocol->observacoes,
        ];
    }

    private function formatProtocolDetail(Protocolo $protocol): array
    {
        $protocol->loadMissing(['lote', 'transportadora', 'recepcaoProtocolo', 'lancamentos']);

        return [
            'uuid' => $protocol->uuid,
            'codigo' => $protocol->codigo,
            'barcode' => $protocol->barcode,
            'data_emissao' => optional($protocol->data_criacao ?? $protocol->created_at)?->toDateTimeString(),
            'quantidade_documentos' => $this->countDocuments($protocol),
            'status' => $this->mapStatus($protocol->status),
            'dados_envio' => $protocol->dados_envio ?? [],
            'protocolo_lancamentos' => $protocol->lancamentos?->map(fn ($item) => $item->toArray())->values()->all() ?? [],
            'observacoes' => $protocol->observacoes,
        ];
    }

    private function countDocuments(Protocolo $protocol): int
    {
        $documents = data_get($protocol->dados_envio, 'posto.documentos', []);

        if (is_array($documents) && $documents !== []) {
            return count($documents);
        }

        return (int) ($protocol->quantidade_documentos ?? 0);
    }

    private function mapStatus(string $status): string
    {
        return match ($status) {
            'ABERTO' => 'Em aberto',
            'FINALIZADO' => 'Finalizado',
            'CHEGOU', 'EXPEDICAO' => 'Chegou na APROMS',
            'PRE_TRIAGEM', 'TRIAGEM' => 'Enviado',
            default => 'Em aberto',
        };
    }
}
