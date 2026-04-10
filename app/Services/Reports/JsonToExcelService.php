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
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class JsonToExcelService
{
    public function __construct(
        private readonly JsonTabularProjectionBuilder $projectionBuilder,
        private readonly ProjectionEstimator $projectionEstimator,
        private readonly DynamicExcelJobStore $jobStore,
        private readonly Dispatcher $dispatcher,
        private readonly UrlGenerator $urlGenerator,
        private readonly Exporter $excelExporter,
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
            new JsonExcelExport($projection),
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

        $jobPayload = [
            ...$input,
            'payload' => $payload,
            'document' => [
                ...$document,
                'mode' => 'async',
                'job_uuid' => $jobUuid,
            ],
            '_estimate' => $estimate,
        ];

        $this->jobStore->createQueued($jobUuid, $jobPayload);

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
                'message' => 'Job de geração dinâmica de Excel não encontrado.',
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
                'message' => 'Job de geração dinâmica de Excel não encontrado.',
                'job_uuid' => $jobUuid,
            ], Response::HTTP_NOT_FOUND);
        }

        if (($status['status'] ?? null) !== 'completed') {
            return new JsonResponse([
                'success' => false,
                'message' => 'O arquivo Excel ainda não está disponível para download.',
                'job_uuid' => $jobUuid,
                'status' => $status['status'] ?? 'unknown',
            ], Response::HTTP_CONFLICT);
        }

        if (! $this->jobStore->hasStoredFile($jobUuid)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'O arquivo Excel gerado não está mais disponível para download.',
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
}
