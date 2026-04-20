<?php

namespace App\Services\Reports;

use App\Exports\Reports\JsonExcelExport;
use App\Jobs\GenerateExcelJob;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Exporter;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class JsonToExcelService
{
    private const JOB_NOT_FOUND_MESSAGE = 'Job de exportação JSON para Excel não encontrado.';

    private const DOWNLOAD_NOT_READY_MESSAGE = 'O arquivo Excel ainda não está disponível para download.';

    private const DOWNLOAD_EXPIRED_MESSAGE = 'O artefato Excel gerado expirou ou não está mais disponível para download.';

    public function __construct(
        private readonly JsonTabularProjectionBuilder $projectionBuilder,
        private readonly ProjectionEstimator $projectionEstimator,
        private readonly DynamicExcelJobStore $jobStore,
        private readonly Dispatcher $dispatcher,
        private readonly UrlGenerator $urlGenerator,
        private readonly Exporter $excelExporter,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    public function handle(array $input): Response
    {
        $payload = $this->decodePayload($input['payload'] ?? []);
        $document = $input['document'] ?? [];
        $export = $input['export'] ?? [];
        $estimate = $this->projectionEstimator->estimate($payload, $export);
        $mode = data_get($document, 'mode', 'auto');

        if ($mode === 'async' || ($mode === 'auto' && ($estimate['should_queue'] ?? false))) {
            return $this->dispatchAsync($input, $payload, $estimate);
        }

        return $this->processSync($input, $payload, $estimate);
    }

    public function processSync(array $input, mixed $payload = null, ?array $estimate = null): HttpResponse
    {
        $artifact = $this->buildExcelArtifact($input, $payload, $estimate);

        return new HttpResponse($artifact['binary'], Response::HTTP_OK, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $artifact['filename']),
            'X-Document-Id' => (string) Str::uuid(),
        ]);
    }

    /**
     * @return array{
     *     binary: string,
     *     filename: string,
     *     projection: array<string, mixed>
     * }
     */
    public function buildExcelArtifact(array $input, mixed $decodedPayload = null, ?array $estimate = null): array
    {
        $document = $input['document'] ?? [];
        $export = $input['export'] ?? [];
        $payload = $decodedPayload ?? $this->decodePayload($input['payload'] ?? []);
        $estimate = $estimate ?? $this->projectionEstimator->estimate($payload, $export);
        $filename = $this->resolveFilename($document);
        $strategy = $this->resolveStrategy((string) ($export['strategy'] ?? 'auto'), $estimate);

        try {
            $projection = $this->projectionBuilder->build($payload, [
                ...$export,
                'strategy' => $strategy,
            ]);
        } catch (Throwable $exception) {
            throw ValidationException::withMessages([
                'export' => [$exception->getMessage()],
            ]);
        }

        $binary = $this->excelExporter->raw(
            new JsonExcelExport($projection, [
                'title' => $document['title'] ?? 'Documento dinâmico',
                'subtitle' => $document['subtitle'] ?? null,
                'generated_at' => now()->format('d/m/Y H:i:s'),
                'header' => is_array($document['header'] ?? null) ? $document['header'] : [],
                'context' => $this->extractDocumentContext($payload),
            ]),
            ExcelWriter::XLSX,
        );

        return [
            'binary' => $binary,
            'filename' => $filename,
            'projection' => $projection,
        ];
    }

    public function dispatchAsync(array $input, mixed $decodedPayload = null, ?array $estimate = null): JsonResponse
    {
        $jobUuid = (string) Str::uuid();
        $document = $input['document'] ?? [];
        $payload = $decodedPayload ?? $this->decodePayload($input['payload'] ?? []);
        $estimate = $estimate ?? $this->projectionEstimator->estimate($payload, $input['export'] ?? []);
        $strategy = $this->resolveStrategy((string) data_get($input, 'export.strategy', 'auto'), $estimate);

        $jobPayload = [
            ...$input,
            'payload' => $payload,
            'document' => [
                ...$document,
                'mode' => 'async',
                'job_uuid' => $jobUuid,
            ],
            'export' => [
                ...($input['export'] ?? []),
                'strategy' => $strategy,
            ],
            '_estimate' => $estimate,
        ];

        $this->jobStore->createQueued($jobUuid, $jobPayload);
        $this->logAsyncLifecycle('queued', $jobUuid, $strategy, $estimate);

        try {
            $this->dispatcher->dispatch(new GenerateExcelJob($jobUuid, $jobPayload));
        } catch (Throwable $exception) {
            $this->jobStore->markFailed($jobUuid, $exception->getMessage());

            throw $exception;
        }

        return new JsonResponse([
            'success' => true,
            'mode' => 'async',
            'job_uuid' => $jobUuid,
            'status' => 'queued',
            'status_url' => $this->statusUrl($jobUuid),
            'download_url' => null,
        ], Response::HTTP_ACCEPTED);
    }

    public function getJobStatus(string $jobUuid): JsonResponse
    {
        $status = $this->jobStore->get($jobUuid);

        if ($status === null) {
            return new JsonResponse([
                'success' => false,
                'message' => self::JOB_NOT_FOUND_MESSAGE,
                'job_uuid' => $jobUuid,
            ], Response::HTTP_NOT_FOUND);
        }

        $downloadAvailable = ($status['status'] ?? null) === 'completed'
            && $this->jobStore->hasStoredFile($jobUuid);

        return new JsonResponse([
            'success' => true,
            ...$status,
            'download_available' => $downloadAvailable,
            'download_url' => $downloadAvailable
                ? $this->downloadUrl($jobUuid)
                : null,
        ], Response::HTTP_OK);
    }

    public function downloadJobResult(string $jobUuid): StreamedResponse|JsonResponse
    {
        $status = $this->jobStore->get($jobUuid);

        if ($status === null) {
            return new JsonResponse([
                'success' => false,
                'message' => self::JOB_NOT_FOUND_MESSAGE,
                'job_uuid' => $jobUuid,
            ], Response::HTTP_NOT_FOUND);
        }

        if (($status['status'] ?? null) !== 'completed') {
            return new JsonResponse([
                'success' => false,
                'message' => self::DOWNLOAD_NOT_READY_MESSAGE,
                'job_uuid' => $jobUuid,
                'status' => $status['status'] ?? 'unknown',
            ], Response::HTTP_CONFLICT);
        }

        if (! $this->jobStore->hasStoredFile($jobUuid)) {
            return new JsonResponse([
                'success' => false,
                'message' => self::DOWNLOAD_EXPIRED_MESSAGE,
                'job_uuid' => $jobUuid,
                'status' => $status['status'] ?? 'unknown',
            ], Response::HTTP_GONE);
        }

        return $this->jobStore->download($jobUuid);
    }

    private function decodePayload(mixed $payload): mixed
    {
        if (! is_string($payload)) {
            return $payload;
        }

        $decoded = json_decode($payload, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $payload;
    }

    private function resolveStrategy(string $requestedStrategy, array $estimate): string
    {
        if ($requestedStrategy !== 'auto') {
            return $requestedStrategy;
        }

        return (string) ($estimate['recommended_strategy'] ?? 'flatten');
    }

    private function resolveFilename(array $document): string
    {
        $filename = (string) ($document['filename'] ?? ('dynamic-document-'.Str::uuid().'.xlsx'));

        if (! Str::endsWith(Str::lower($filename), '.xlsx')) {
            $filename .= '.xlsx';
        }

        return $filename;
    }

    private function statusUrl(string $jobUuid): string
    {
        return $this->urlGenerator->route('reports.dynamic-json.excel.status', [
            'job_uuid' => $jobUuid,
        ]);
    }

    private function downloadUrl(string $jobUuid): string
    {
        return $this->urlGenerator->route('reports.dynamic-json.excel.download', [
            'job_uuid' => $jobUuid,
        ]);
    }

    private function logAsyncLifecycle(string $status, string $jobUuid, string $strategy, array $estimate, ?int $durationMs = null): void
    {
        $this->logger()->info('reports.dynamic_excel.async', array_filter([
            'job_uuid' => $jobUuid,
            'status' => $status,
            'strategy' => $strategy,
            'estimated_rows' => $estimate['estimated_rows'] ?? null,
            'estimated_sheets' => $estimate['estimated_sheets'] ?? null,
            'duration_ms' => $durationMs,
        ], static fn (mixed $value): bool => $value !== null));
    }

    private function logger(): LoggerInterface
    {
        return $this->logger ?? new NullLogger();
    }

    private function extractDocumentContext(mixed $payload): array
    {
        $root = $this->normalizeContextValue($payload);
        $subject = is_array($root) && array_is_list($root)
            ? $this->normalizeContextValue($root[0] ?? [])
            : $root;

        if (! is_array($subject)) {
            return [
                'company_name' => null,
                'secondary_line' => null,
                'highlights' => [],
            ];
        }

        $highlights = [];

        foreach ($this->highlightCandidates($root, $subject) as $label => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $highlights[] = [
                'label' => $label,
                'value' => $value,
            ];
        }

        return [
            'company_name' => $this->firstAvailable($subject, [
                'razao_social',
                'razao_social_posto',
                'empresa',
                'nome',
                'nome_posto',
                'cliente',
                'transportadora',
                'fornecedor',
            ]),
            'secondary_line' => $this->buildSecondaryLine($subject),
            'highlights' => array_slice($highlights, 0, 6),
        ];
    }

    private function highlightCandidates(mixed $root, array $subject): array
    {
        return [
            'Posto' => $subject['id_posto'] ?? null,
            'Documento' => $this->firstAvailable($subject, ['cpf_cnpj_posto', 'cpf_cnpj', 'cnpj', 'cpf', 'documento']),
            'Status' => $subject['status_fat_posto'] ?? ($subject['status'] ?? null),
            'Faturas' => isset($subject['faturas']) && is_array($subject['faturas']) ? count($subject['faturas']) : null,
            'Transportadoras' => $subject['qtdTransportadoras'] ?? null,
            'Valor total' => $subject['valor_total'] ?? null,
            'Valor pendente' => $subject['valor_pendente'] ?? null,
            'Registros' => is_array($root) && array_is_list($root) ? count($root) : null,
        ];
    }

    private function buildSecondaryLine(array $subject): ?string
    {
        $parts = array_values(array_filter([
            $this->firstAvailable($subject, ['cpf_cnpj_posto', 'cpf_cnpj', 'cnpj', 'cpf', 'documento']),
            isset($subject['id_posto']) ? 'Posto '.$subject['id_posto'] : null,
            $subject['status_fat_posto'] ?? ($subject['status'] ?? null),
        ], static fn (mixed $value): bool => is_string($value) ? trim($value) !== '' : $value !== null));

        if ($parts === []) {
            return null;
        }

        return implode('  •  ', array_map(static fn (mixed $value): string => (string) $value, $parts));
    }

    private function firstAvailable(array $source, array $keys): mixed
    {
        foreach ($keys as $key) {
            $value = $source[$key] ?? null;

            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function normalizeContextValue(mixed $value): mixed
    {
        if ($value instanceof \JsonSerializable) {
            $value = $value->jsonSerialize();
        }

        if ($value instanceof \stdClass) {
            $value = get_object_vars($value);
        }

        if (! is_array($value)) {
            return $value;
        }

        $normalized = [];

        foreach ($value as $key => $item) {
            $normalized[$key] = $this->normalizeContextValue($item);
        }

        return $normalized;
    }
}
