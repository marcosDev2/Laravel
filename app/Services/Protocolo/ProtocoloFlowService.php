<?php

namespace App\Services\Protocolo;

use App\Models\Protocolo\Protocolo;
use App\Models\User;
use App\Repositories\Protocolo\ProtocoloRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProtocoloFlowService
{
    private const APROMS_CNPJS = [
        '04369329000185',
        '37168145000106',
    ];

    public function __construct(
        private readonly ProtocoloRepository $repository,
        private readonly BarcodeService $barcodeService,
        private readonly ProtocoloStatusTransitionService $statusTransition,
    ) {
    }

    public function listByStatus(array $status, array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = Protocolo::query()
            ->with(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo'])
            ->whereIn('status', $status);

        if (! empty($params['search'])) {
            $search = trim((string) $params['search']);

            if ($search !== '') {
                $query->where(function ($inner) use ($search) {
                    $inner->where('codigo', 'ilike', '%' . $search . '%')
                        ->orWhere('barcode', 'ilike', '%' . $search . '%')
                        ->orWhereHas('lote', function ($loteQuery) use ($search) {
                            $loteQuery->where('codigo', 'ilike', '%' . $search . '%');
                        });
                });
            }
        }

        $paginator = $query->orderByDesc('created_at')->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(fn (Protocolo $protocol) => $this->formatProtocolSummary($protocol))
        );

        return $paginator;
    }

    public function listAll(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginate($params, (int) ($params['per_page'] ?? 15));
    }

    public function codigoBarrasExiste(string $codigo): array
    {
        $codigo = trim($codigo);

        return [
            'data' => [
                'codigo' => $codigo,
                'exists' => Protocolo::query()->where('barcode', $codigo)->exists(),
            ],
        ];
    }

    public function listUsuariosInternos(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = User::query()
            ->whereIn('pessoa_uuid', function ($subQuery): void {
                $subQuery->select('uuid')
                    ->from('crm.pessoa')
                    ->whereRaw("regexp_replace(cpf_cnpj, '\\D', '', 'g') in (?, ?)", self::APROMS_CNPJS);
            })
            ->where('ativo', true);

        if (! empty($params['search'])) {
            $search = trim((string) $params['search']);

            if ($search !== '') {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('nome', 'ilike', '%' . $search . '%')
                        ->orWhere('email', 'ilike', '%' . $search . '%')
                        ->orWhere('cpf', 'ilike', '%' . $search . '%');
                });
            }
        }

        $paginator = $query->orderBy('nome')->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(fn (User $user) => [
                'uuid' => $user->uuid,
                'pessoa_uuid' => $user->pessoa_uuid,
                'nome' => $user->nome,
                'email' => $user->email,
                'cpf' => $user->cpf,
                'ativo' => (bool) $user->ativo,
            ])
        );

        return $paginator;
    }

    public function createRecepcao(array $data): array
    {
        return $this->recepcionarProtocolosIdentificados($data);
    }

    public function updateRecepcao(string $uuid, array $data): array
    {
        $protocolo = $this->repository->findByUuidOrFail($uuid);
        $recepcao = $protocolo->recepcaoProtocolo()->firstOrFail();

        $recepcao = $this->repository->updateRecepcaoProtocolo($recepcao, array_filter([
            'nome_entregador' => $data['nome_entregador'] ?? $recepcao->nome_entregador,
            'documento_entregador' => $data['documento_entregador'] ?? $recepcao->documento_entregador,
            'quantidade_total' => $data['quantidade_total'] ?? $recepcao->quantidade_total,
            'avariado' => array_key_exists('avariado', $data) ? (bool) $data['avariado'] : $recepcao->avariado,
            'obs_avaria' => $data['obs_avaria'] ?? $recepcao->obs_avaria,
            'via_recebimento' => $data['via_recebimento'] ?? $recepcao->via_recebimento,
            'numero_registro' => $data['numero_registro'] ?? $recepcao->numero_registro,
            'funcionario_responsavel_uuid' => $data['funcionario_responsavel_uuid'] ?? $recepcao->funcionario_responsavel_uuid,
            'observacoes' => $data['observacoes'] ?? $recepcao->observacoes,
            'envelopes_identificados' => array_key_exists('envelopes_identificados', $data) ? true : $recepcao->envelopes_identificados,
        ], static fn ($value) => $value !== null));

        $protocolo = $this->repository->updateProtocolo($protocolo, [
            ...$this->statusTransition->attributesForStatus(Protocolo::STATUS_RECEPCIONADO, $protocolo, $data),
            'identificado' => (bool) ($data['identificado'] ?? $protocolo->identificado),
            'observacoes' => $data['observacoes'] ?? $protocolo->observacoes,
            'dados_envio' => $this->mergeDadosEnvio($protocolo->dados_envio, $data, 'recepcao'),
        ]);

        return ['data' => $this->formatProtocolDetail($protocolo->fresh(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo', 'lancamentos']))];
    }

    private function recepcionarProtocolosIdentificados(array $data): array
    {
        $identifiers = $this->normalizeProtocolIdentifiers($data['envelopes_identificados']);
        $codes = array_values(array_filter(array_column($identifiers, 'codigo')));
        $barcodes = array_values(array_filter(array_column($identifiers, 'barcode')));

        $protocols = DB::transaction(function () use ($data, $identifiers, $codes, $barcodes) {
            $protocols = Protocolo::query()
                ->with(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo', 'lancamentos'])
                ->where(function ($query) use ($codes, $barcodes): void {
                    if ($codes !== []) {
                        $query->whereIn('codigo', $codes);
                    }

                    if ($barcodes !== []) {
                        $method = $codes === [] ? 'whereIn' : 'orWhereIn';
                        $query->{$method}('barcode', $barcodes);
                    }
                })
                ->lockForUpdate()
                ->get();

            $protocolsByCode = $protocols->keyBy('codigo');
            $protocolsByBarcode = $protocols->keyBy('barcode');

            $missingIdentifiers = collect($identifiers)
                ->filter(fn (array $identifier): bool => $this->protocolForIdentifier($identifier, $protocolsByCode, $protocolsByBarcode) === null)
                ->pluck('value')
                ->values()
                ->all();

            if ($missingIdentifiers !== []) {
                throw ValidationException::withMessages([
                    'envelopes_identificados' => ['Protocolos não encontrados: ' . implode(', ', $missingIdentifiers) . '.'],
                ]);
            }

            $invalidStatus = $protocols
                ->filter(fn (Protocolo $protocol): bool => $protocol->status !== Protocolo::STATUS_PRE_TRIAGEM)
                ->map(fn (Protocolo $protocol): string => $protocol->codigo . ' (' . $protocol->status . ')')
                ->values()
                ->all();

            if ($invalidStatus !== []) {
                throw ValidationException::withMessages([
                    'envelopes_identificados' => ['Somente protocolos enviados podem ser recepcionados: ' . implode(', ', $invalidStatus) . '.'],
                ]);
            }

            $updated = [];

            $rawIdentifiers = array_column($identifiers, 'value');

            foreach ($identifiers as $identifier) {
                /** @var Protocolo $protocol */
                $protocol = $this->protocolForIdentifier($identifier, $protocolsByCode, $protocolsByBarcode);
                $recepcaoData = $this->recepcaoPayloadForProtocol($data, $rawIdentifiers, $identifier['value'], $protocol->codigo);

                $this->repository->updateOrCreateRecepcaoProtocolo($protocol->uuid, [
                    'nome_entregador' => $data['nome_entregador'] ?? null,
                    'documento_entregador' => $data['documento_entregador'] ?? null,
                    'quantidade_total' => $data['quantidade_total'] ?? null,
                    'avariado' => (bool) ($data['avariado'] ?? false),
                    'obs_avaria' => $data['obs_avaria'] ?? null,
                    'via_recebimento' => $data['via_recebimento'] ?? null,
                    'numero_registro' => $data['numero_registro'] ?? null,
                    'funcionario_responsavel_uuid' => $data['funcionario_responsavel_uuid'] ?? null,
                    'observacoes' => $data['observacoes'] ?? null,
                    'envelopes_identificados' => true,
                ]);

                $protocol = $this->repository->updateProtocolo($protocol, [
                    ...$this->statusTransition->attributesForStatus(Protocolo::STATUS_RECEPCIONADO, $protocol, $data),
                    'identificado' => true,
                    'funcionario_responsavel_uuid' => $data['funcionario_responsavel_uuid'] ?? $protocol->funcionario_responsavel_uuid,
                    'observacoes' => $data['observacoes'] ?? $protocol->observacoes,
                    'dados_envio' => $this->mergeDadosEnvio($protocol->dados_envio, $recepcaoData, 'recepcao'),
                ]);

                $updated[] = $protocol->fresh(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo', 'lancamentos']);
            }

            return $updated;
        });

        return [
            'data' => collect($protocols)
                ->map(fn (Protocolo $protocol): array => $this->formatProtocolDetail($protocol))
                ->values()
                ->all(),
        ];
    }

    public function createPreTriagem(array $data): array
    {
        return $this->createFlowProtocol('PRE_TRIAGEM', $data);
    }

    public function updatePreTriagem(string $uuid, array $data): array
    {
        return $this->updateFlowProtocol($uuid, 'PRE_TRIAGEM', $data);
    }

    public function createTriagem(array $data): array
    {
        return $this->createFlowProtocol('TRIAGEM', $data);
    }

    public function updateTriagem(string $uuid, array $data): array
    {
        return $this->updateFlowProtocol($uuid, 'TRIAGEM', $data);
    }

    public function createExpedicao(array $data): array
    {
        return $this->createFlowProtocol('EXPEDICAO', $data);
    }

    public function createExpedicaoSemIdentificacao(array $data): array
    {
        return $this->createFlowProtocol('EXPEDICAO', array_merge($data, ['identificado' => false]));
    }

    public function updateExpedicao(string $uuid, array $data): array
    {
        return $this->updateFlowProtocol($uuid, 'EXPEDICAO', $data);
    }

    public function finalizar(array $uuids): array
    {
        $updated = 0;

        foreach ($uuids as $uuid) {
            $protocol = $this->repository->findByUuid((string) $uuid);
            if (! $protocol) {
                continue;
            }

            DB::transaction(function () use ($protocol): void {
                $this->repository->updateProtocolo($protocol, [
                    ...$this->statusTransition->attributesForStatus(Protocolo::STATUS_FINALIZADO, $protocol),
                    'dados_envio' => $this->mergeDadosEnvio($protocol->dados_envio, ['finalizado_em' => now()->toDateTimeString()], 'finalizacao'),
                ]);
                $this->inactivateProtocolLancamentos($protocol->uuid, 'finalizado');
            });
            $updated++;
        }

        return ['updated' => $updated, 'ignored' => max(0, count($uuids) - $updated)];
    }

    public function registrarChegada(array $codes): array
    {
        $updated = 0;
        $alreadyProcessed = 0;
        $missingCodes = [];

        foreach ($codes as $code) {
            $protocol = $this->findByCodeOrBarcode((string) $code);
            if (! $protocol) {
                $missingCodes[] = (string) $code;
                continue;
            }

            if ($protocol->status === 'CHEGOU') {
                $alreadyProcessed++;
                continue;
            }

            $this->repository->updateProtocolo($protocol, [
                ...$this->statusTransition->attributesForStatus(Protocolo::STATUS_CHEGOU, $protocol),
                'dados_envio' => $this->mergeDadosEnvio($protocol->dados_envio, ['chegada_em' => now()->toDateTimeString()], 'chegada'),
            ]);
            $updated++;
        }

        return [
            'updated' => $updated,
            'alreadyProcessed' => $alreadyProcessed,
            'missingCodes' => $missingCodes,
        ];
    }

    public function listPreExpedicao(array $params = []): LengthAwarePaginator
    {
        return $this->listByStatus(['TRIAGEM', 'PRE_EXPEDICAO'], $params);
    }

    public function listExpedicao(array $params = []): LengthAwarePaginator
    {
        return $this->listByStatus(['EXPEDICAO', 'PRE_EXPEDICAO'], $params);
    }

    public function listFinalizacao(array $params = []): LengthAwarePaginator
    {
        return $this->listByStatus(['CHEGOU', 'FINALIZADO'], $params);
    }

    public function buscarPorCodigo(string $codigo): ?array
    {
        $protocol = $this->findByCodeOrBarcode($codigo);

        return $protocol ? ['data' => $this->formatProtocolDetail($protocol->loadMissing(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo', 'lancamentos']))] : null;
    }

    public function showByUuid(string $uuid): ?array
    {
        $protocol = $this->repository->findByUuid($uuid);

        return $protocol ? ['data' => $this->formatProtocolDetail($protocol->loadMissing(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo', 'lancamentos']))] : null;
    }

    public function contexto(array $params = []): array
    {
        $codigo = $params['codigo'] ?? null;
        $selectedIds = $params['selected_ids'] ?? [];
        $itemUuid = $params['item_uuid'] ?? null;

        $query = Protocolo::query()->with(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo']);

        if ($itemUuid) {
            $query->where('uuid', $itemUuid);
        } elseif (! empty($selectedIds)) {
            $query->whereIn('uuid', (array) $selectedIds);
        } elseif ($codigo) {
            $protocol = $this->findByCodeOrBarcode((string) $codigo);
            return ['data' => $protocol ? $this->formatProtocolDetail($protocol) : null];
        }

        return ['data' => $query->limit(50)->get()->map(fn (Protocolo $protocol) => $this->formatProtocolDetail($protocol))->values()->all()];
    }

    public function documentosExtras(array $params = []): array
    {
        $protocol = null;

        if (! empty($params['codigo'])) {
            $protocol = $this->findByCodeOrBarcode((string) $params['codigo']);
        } elseif (! empty($params['item_uuid'])) {
            $protocol = $this->repository->findByUuid((string) $params['item_uuid']);
        }

        $documents = $this->extractDocumentosExtras($protocol);

        return ['data' => is_array($documents) ? array_values($documents) : []];
    }

    public function preExpedicaoPorIds(array $ids): array
    {
        $protocols = Protocolo::query()
            ->with(['lote', 'remetente', 'transportadora'])
            ->whereIn('uuid', $ids)
            ->get();

        return ['data' => $protocols->map(fn (Protocolo $protocol) => $this->formatProtocolDetail($protocol))->values()->all()];
    }

    private function createFlowProtocol(string $status, array $data, ?callable $afterCreate = null): array
    {
        $lote = $this->resolveLote($data);
        $stageKey = $this->stageKey($status);

        $protocol = DB::transaction(function () use ($status, $data, $afterCreate, $lote, $stageKey) {
            $protocol = $this->repository->createProtocolo([
                'lote_uuid' => $lote->uuid,
                'codigo' => null,
                'barcode' => null,
                'identificado' => (bool) ($data['identificado'] ?? false),
                'dados_envio' => [$stageKey => $data],
                'transportadora_uuid' => $data['transportadora_uuid'] ?? null,
                'quantidade_documentos' => $data['quantidade_documentos'] ?? $data['quantidade_total'] ?? null,
                'funcionario_responsavel_uuid' => $data['funcionario_responsavel_uuid'] ?? null,
                'observacoes' => $data['observacoes'] ?? $data['obs_avaria'] ?? null,
                'finalizado_em' => $data['finalizado_em'] ?? null,
                ...$this->statusTransition->attributesForStatus($status, null, $data),
            ]);

            $protocol = $protocol->fresh();

            $barcode = $this->barcodeService->generate($protocol->numero_sequencial);
            $codigo = sprintf('%06d', $protocol->numero_sequencial);

            $protocol = $this->repository->updateProtocolo($protocol, [
                'codigo' => $codigo,
                'barcode' => $barcode,
            ]);

            if ($afterCreate) {
                $afterCreate($protocol);
            }

            return $protocol->fresh(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo']);
        });

        return ['data' => $this->formatProtocolDetail($protocol)];
    }

    private function updateFlowProtocol(string $uuid, string $status, array $data): array
    {
        $protocol = $this->repository->findByUuidOrFail($uuid);

        $protocol = $this->repository->updateProtocolo($protocol, [
            'identificado' => array_key_exists('identificado', $data) ? (bool) $data['identificado'] : $protocol->identificado,
            'transportadora_uuid' => $data['transportadora_uuid'] ?? $protocol->transportadora_uuid,
            'quantidade_documentos' => $data['quantidade_documentos'] ?? $protocol->quantidade_documentos,
            'finalizado_em' => $data['finalizado_em'] ?? $protocol->finalizado_em,
            'funcionario_responsavel_uuid' => $data['funcionario_responsavel_uuid'] ?? $protocol->funcionario_responsavel_uuid,
            'observacoes' => $data['observacoes'] ?? $protocol->observacoes,
            'dados_envio' => $this->mergeDadosEnvio($protocol->dados_envio, $data, $this->stageKey($status)),
            ...$this->statusTransition->attributesForStatus($status, $protocol, $data),
        ]);

        return ['data' => $this->formatProtocolDetail($protocol->fresh(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo', 'lancamentos']))];
    }

    private function resolveLote(array $data)
    {
        if (! empty($data['lote_uuid'])) {
            return $this->repository->findLoteByUuidOrFail((string) $data['lote_uuid']);
        }

        if (! empty($data['lote_codigo'])) {
            $existing = $this->repository->findLoteByCodigo((string) $data['lote_codigo']);
            if ($existing) {
                return $existing;
            }

            return $this->repository->createLote([
                'codigo' => (string) $data['lote_codigo'],
            ]);
        }

        return $this->repository->createLote([
            'codigo' => 'L-' . Str::upper(Str::substr((string) Str::uuid(), 0, 8)),
        ]);
    }

    private function mergeDadosEnvio(mixed $current, array $data, string $section): array
    {
        if (is_string($current)) {
            $decoded = json_decode($current, true);
            $current = is_array($decoded) ? $decoded : [];
        }

        $current ??= [];
        $merged = $current;
        $merged[$section] = array_replace_recursive($merged[$section] ?? [], $data);

        return $merged;
    }

    /**
     * @param  array<int, mixed>  $identifiers
     * @return array<int, array{value:string,codigo:?string,barcode:?string}>
     */
    private function normalizeProtocolIdentifiers(array $identifiers): array
    {
        $normalized = [];

        foreach ($identifiers as $identifier) {
            $value = trim((string) $identifier);

            if ($value === '' || preg_match('/^\d{13}$/', $value) !== 1 || (int) $value < 1) {
                throw ValidationException::withMessages([
                    'envelopes_identificados' => ['Informe apenas códigos de barras de 13 dígitos de protocolos identificados.'],
                ]);
            }

            $normalized[$value] = [
                'value' => $value,
                'codigo' => null,
                'barcode' => $value,
            ];
        }

        return array_values($normalized);
    }

    private function protocolForIdentifier(array $identifier, mixed $protocolsByCode, mixed $protocolsByBarcode): ?Protocolo
    {
        if ($identifier['codigo'] !== null && $protocolsByCode->has($identifier['codigo'])) {
            return $protocolsByCode->get($identifier['codigo']);
        }

        if ($identifier['barcode'] !== null && $protocolsByBarcode->has($identifier['barcode'])) {
            return $protocolsByBarcode->get($identifier['barcode']);
        }

        return null;
    }

    /**
     * @param  array<int, string>  $identifiers
     */
    private function recepcaoPayloadForProtocol(array $data, array $identifiers, string $identifier, string $code): array
    {
        return array_merge($data, [
            'envelopes_identificados' => $identifiers,
            'envelope_identificado' => $identifier,
            'codigo_identificado' => $code,
        ]);
    }

    private function stageKey(string $status): string
    {
        return match ($status) {
            'RECEPCIONADO' => 'recepcao',
            'PRE_TRIAGEM' => 'pre_triagem',
            'TRIAGEM' => 'triagem',
            'PRE_EXPEDICAO' => 'pre_expedicao',
            'EXPEDICAO' => 'expedicao',
            'FINALIZADO' => 'finalizacao',
            'CHEGOU' => 'chegada',
            default => Str::snake($status),
        };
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

    private function findByCodeOrBarcode(string $code): ?Protocolo
    {
        return Protocolo::query()
            ->with(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo'])
            ->where(function ($query) use ($code) {
                $query->where('codigo', $code)
                    ->orWhere('barcode', $code);
            })
            ->first();
    }

    private function formatProtocol(Protocolo $protocol): array
    {
        $protocol->loadMissing(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo']);

        $stageKey = $this->stageKey($protocol->status);

        return [
            'uuid' => $protocol->uuid,
            'codigo' => $protocol->codigo,
            'lote_codigo' => $protocol->lote?->codigo,
            'barcode' => $protocol->barcode,
            'remetente' => $protocol->remetente?->nome
                ?? data_get($protocol->dados_envio, $stageKey . '.remetente')
                ?? data_get($protocol->dados_envio, 'remetente')
                ?? $protocol->recepcaoProtocolo?->nome_entregador,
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

    private function formatProtocolSummary(Protocolo $protocol): array
    {
        return $this->formatProtocol($protocol);
    }

    private function formatProtocolDetail(Protocolo $protocol): array
    {
        $protocol->loadMissing(['lote', 'remetente', 'transportadora', 'recepcaoProtocolo', 'lancamentos']);

        $data = $this->formatProtocol($protocol);
        $data['recepcao_protocolo'] = $protocol->recepcaoProtocolo?->toArray();
        $data['protocolo_lancamentos'] = $protocol->lancamentos
            ?->map(fn ($item) => $item->toArray())
            ->values()
            ->all() ?? [];

        return $data;
    }

    private function extractDocumentosExtras(?Protocolo $protocol): array
    {
        if ($protocol === null) {
            return [];
        }

        $stageKey = $this->stageKey($protocol->status);
        $paths = ['documents'];

        if ($stageKey === 'pre_triagem') {
            $paths = array_merge($paths, ['pre_triagem.anexos']);
        } else {
            $paths = array_merge($paths, [
                $stageKey . '.documents',
                $stageKey . '.anexos',
            ]);
        }

        foreach ($paths as $path) {
            $documents = data_get($protocol->dados_envio, $path, []);

            if (is_array($documents) && $documents !== []) {
                return $documents;
            }
        }

        return [];
    }
}
