<?php

namespace App\Services\Posto;

use App\Models\Protocolo\Protocolo;
use App\Repositories\Faturamento\LancamentoItemRepository as PostoLancamentoItemRepository;
use App\Repositories\Lancamento\ConsultaLancamentoRepository;
use App\Repositories\Protocolo\ProtocoloRepository;
use App\Services\Protocolo\BarcodeService;
use App\Services\Protocolo\ProtocoloStatusTransitionService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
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
        private readonly ProtocoloStatusTransitionService $statusTransition,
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
                'Cancelado' => 0,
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
        $protocol = null;

        if (! empty($filters['protocolo_uuid'])) {
            $protocol = $this->findProtocolOrFail((string) $filters['protocolo_uuid'], $postoPessoaUuid);
            $selectedItemUuids = $this->selectedItemUuidsForProtocol($protocol);
        }

        $paginator = $this->consultaLancamentoRepository->paginate(array_merge($filters, [
            'disponivel_para_protocolo' => true,
            'ignorar_protocolo_uuid' => $protocol?->uuid,
        ]), $postoPessoaUuid, $page, $perPage);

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

        $existingProtocol = $protocol;

        $protocol = $this->transactionWithActiveLinkGuard(function () use ($existingProtocol, $selected, $postoPessoaUuid, $usuarioUuid, $payload, $postoNome, $uuids) {
            $this->ensureLancamentosAvailableForActiveProtocol($selected, $existingProtocol?->uuid);

            $savedProtocol = $this->persistPostoProtocol($existingProtocol, $selected, $postoPessoaUuid, $usuarioUuid, $payload, true, $postoNome, $uuids, Protocolo::STATUS_ABERTO);
            $this->replaceProtocolLancamentos($savedProtocol, $selected);

            return $savedProtocol->fresh(['lote', 'transportadora', 'recepcaoProtocolo', 'lancamentos']);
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

        $existingProtocol = $protocol;

        $protocol = $this->transactionWithActiveLinkGuard(function () use ($existingProtocol, $selected, $postoPessoaUuid, $usuarioUuid, $payload, $identificado, $postoNome, $uuids) {
            $this->ensureLancamentosAvailableForActiveProtocol($selected, $existingProtocol?->uuid);

            $savedProtocol = $this->persistPostoProtocol($existingProtocol, $selected, $postoPessoaUuid, $usuarioUuid, $payload, $identificado, $postoNome, $uuids, Protocolo::STATUS_PRE_TRIAGEM);
            $this->replaceProtocolLancamentos($savedProtocol, $selected);

            return $savedProtocol->fresh(['lote', 'transportadora', 'recepcaoProtocolo', 'lancamentos']);
        });

        return ['data' => $this->formatProtocolDetail($protocol)];
    }

    public function cancel(string $uuid, string $postoPessoaUuid, string $usuarioUuid, array $payload = []): array
    {
        $protocol = $this->findProtocolOrFail($uuid, $postoPessoaUuid);

        $this->statusTransition->assertCanCancelFromPosto($protocol);

        $dadosEnvio = $protocol->dados_envio ?? [];
        data_set($dadosEnvio, 'posto.cancelado', true);
        data_set($dadosEnvio, 'posto.cancelado_em', now()->toDateTimeString());
        data_set($dadosEnvio, 'posto.usuario_cancelamento_uuid', $usuarioUuid);

        if (array_key_exists('observacoes', $payload)) {
            data_set($dadosEnvio, 'posto.observacoes_cancelamento', $payload['observacoes']);
        }

        $protocol = DB::transaction(function () use ($protocol, $usuarioUuid, $payload, $dadosEnvio) {
            $savedProtocol = $this->protocoloRepository->updateProtocolo($protocol, array_merge(
                $this->statusTransition->attributesForStatus(Protocolo::STATUS_CANCELADO, $protocol),
                [
                    'cancelado_por_uuid' => $usuarioUuid,
                    'motivo_cancelamento' => $payload['observacoes'] ?? null,
                    'dados_envio' => $dadosEnvio,
                    'observacoes' => $payload['observacoes'] ?? $protocol->observacoes,
                ]
            ));

            $this->inactivateProtocolLancamentos($savedProtocol->uuid, 'cancelado');

            return $savedProtocol->fresh(['lote', 'transportadora', 'recepcaoProtocolo', 'lancamentos']);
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

        $attributes = array_merge($attributes, $this->statusTransition->attributesForStatus($status, $protocol));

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
            ->where('ativo', true)
            ->update([
                'ativo' => false,
                'desvinculado_em' => now(),
                'desvinculado_motivo' => 'substituido',
                'updated_at' => now(),
            ]);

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
                'ativo' => true,
                'desvinculado_em' => null,
                'desvinculado_motivo' => null,
            ]);
        }
    }

    private function ensureOpenProtocol(Protocolo $protocol): void
    {
        if ($protocol->status !== Protocolo::STATUS_ABERTO) {
            abort(409, 'Somente protocolos em aberto podem ser alterados.');
        }
    }

    private function inactivateProtocolLancamentos(string $protocolUuid, string $motivo): void
    {
        DB::table('protocolo.protocolo_lancamento')
            ->where('protocolo_uuid', $protocolUuid)
            ->where('ativo', true)
            ->update([
                'ativo' => false,
                'desvinculado_em' => now(),
                'desvinculado_motivo' => $motivo,
                'updated_at' => now(),
            ]);
    }

    private function ensureLancamentosAvailableForActiveProtocol(array $selected, ?string $currentProtocolUuid = null): void
    {
        $lancamentoUuids = array_values(array_unique(array_map(
            static fn (object $row): string => (string) $row->lancamento_uuid,
            $selected
        )));

        if ($lancamentoUuids === []) {
            return;
        }

        $conflictingProtocol = DB::table('protocolo.protocolo_lancamento as pl')
            ->join('protocolo.protocolo as p', 'p.uuid', '=', 'pl.protocolo_uuid')
            ->whereIn('pl.lancamento_uuid', $lancamentoUuids)
            ->where('pl.ativo', true)
            ->when($currentProtocolUuid !== null, fn ($query) => $query->where('p.uuid', '<>', $currentProtocolUuid))
            ->select('p.codigo')
            ->first();

        if ($conflictingProtocol !== null) {
            abort(409, sprintf(
                'Lancamento ja vinculado ao protocolo ativo %s.',
                $conflictingProtocol->codigo ?? 'sem codigo'
            ));
        }
    }

    private function transactionWithActiveLinkGuard(callable $callback): mixed
    {
        try {
            return DB::transaction($callback);
        } catch (QueryException $exception) {
            if ($this->isActiveLinkUniqueViolation($exception)) {
                abort(409, 'Lancamento ja vinculado a outro protocolo ativo.');
            }

            throw $exception;
        }
    }

    private function isActiveLinkUniqueViolation(QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'protocolo_lancamento_lancamento_ativo_unique')
            || str_contains($message, 'SQLSTATE[23505]')
            || (string) $exception->getCode() === '23505';
    }

    private function selectedItemUuidsForProtocol(Protocolo $protocol): array
    {
        $lancamentoUuids = $protocol->lancamentosAtivos()->pluck('lancamento_uuid')->all();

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
            'protocolo_lancamentos' => $this->displayLancamentos($protocol),
            'observacoes' => $protocol->observacoes,
        ];
    }

    private function displayLancamentos(Protocolo $protocol): array
    {
        $lancamentos = $protocol->lancamentos ?? collect();
        $ativos = $lancamentos->where('ativo', true);

        return ($ativos->isNotEmpty() ? $ativos : $lancamentos)
            ->map(fn ($item) => $item->toArray())
            ->values()
            ->all();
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
            Protocolo::STATUS_ABERTO => 'Em aberto',
            Protocolo::STATUS_RECEPCIONADO, Protocolo::STATUS_PRE_EXPEDICAO => 'Enviado',
            Protocolo::STATUS_CANCELADO => 'Cancelado',
            Protocolo::STATUS_FINALIZADO => 'Finalizado',
            Protocolo::STATUS_CHEGOU, Protocolo::STATUS_EXPEDICAO => 'Chegou na APROMS',
            Protocolo::STATUS_PRE_TRIAGEM, Protocolo::STATUS_TRIAGEM => 'Enviado',
            default => 'Em aberto',
        };
    }
}
