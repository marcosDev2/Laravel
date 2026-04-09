<?php

namespace App\Services\Reports;

use App\Jobs\GenerateDynamicPdfJob;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class DynamicPdfService
{
    private const AUTO_ASYNC_THRESHOLD_BYTES = 262144;

    public function __construct(
        private readonly JsonDocumentNormalizer $normalizer,
        private readonly DocumentLayoutBuilder $layoutBuilder,
        private readonly BladeDocumentRenderer $renderer,
        private readonly PdfGenerator $pdfGenerator,
        private readonly DynamicPdfJobStore $jobStore,
        private readonly Dispatcher $dispatcher,
        private readonly UrlGenerator $urlGenerator,
    ) {}

    public function handle(array $input): Response
    {
        $mode = data_get($input, 'document.mode', 'auto');

        if ($mode === 'async' || ($mode === 'auto' && $this->shouldDispatchAsync($input))) {
            return $this->dispatchAsync($input);
        }

        return $this->processSync($input);
    }

    public function processSync(array $input): HttpResponse
    {
        $artifact = $this->buildPdfArtifact($input);

        return new HttpResponse($artifact['binary'], Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('inline; filename="%s"', $artifact['filename']),
            'X-Document-Id' => (string) Str::uuid(),
        ]);
    }

    /**
     * @return array{binary: string, filename: string, html: string}
     */
    public function buildPdfArtifact(array $input): array
    {
        $document = $input['document'] ?? [];
        $payload = $this->decodePayload($input['payload'] ?? []);
        $filename = $this->resolveFilename($document);

        $normalizedDocument = $this->normalizer->normalize($payload, $document);
        $layout = $this->layoutBuilder->build($normalizedDocument, $document);
        $html = $this->renderer->render($layout);
        $pdfBinary = $this->pdfGenerator->generate($html);

        return [
            'binary' => $pdfBinary,
            'filename' => $filename,
            'html' => $html,
        ];
    }

    public function dispatchAsync(array $input): JsonResponse
    {
        $jobUuid = (string) Str::uuid();
        $document = $input['document'] ?? [];

        $payload = [
            ...$input,
            'document' => [
                ...$document,
                'mode' => 'async',
                'job_uuid' => $jobUuid,
            ],
        ];

        $this->jobStore->createQueued($jobUuid, $payload);

        try {
            $this->dispatcher->dispatch(new GenerateDynamicPdfJob($jobUuid, $payload));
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
                'message' => 'Job de geração dinâmica de PDF não encontrado.',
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
                'message' => 'Job de geração dinâmica de PDF não encontrado.',
                'job_uuid' => $jobUuid,
            ], Response::HTTP_NOT_FOUND);
        }

        if (($status['status'] ?? null) !== 'completed') {
            return new JsonResponse([
                'success' => false,
                'message' => 'O PDF ainda não está disponível para download.',
                'job_uuid' => $jobUuid,
                'status' => $status['status'] ?? 'unknown',
            ], Response::HTTP_CONFLICT);
        }

        if (! $this->jobStore->hasStoredFile($jobUuid)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'O PDF gerado não está mais disponível para download.',
                'job_uuid' => $jobUuid,
                'status' => $status['status'] ?? 'unknown',
            ], Response::HTTP_GONE);
        }

        return $this->jobStore->download($jobUuid);
    }

    private function shouldDispatchAsync(array $input): bool
    {
        return $this->payloadSizeInBytes($input['payload'] ?? []) > self::AUTO_ASYNC_THRESHOLD_BYTES;
    }

    private function decodePayload(mixed $payload): mixed
    {
        if (! is_string($payload)) {
            return $payload;
        }

        $decoded = json_decode($payload, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $payload;
    }

    private function payloadSizeInBytes(mixed $payload): int
    {
        if (is_string($payload)) {
            return strlen($payload);
        }

        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded === false ? 0 : strlen($encoded);
    }

    private function resolveFilename(array $document): string
    {
        $filename = (string) ($document['filename'] ?? ('dynamic-document-'.Str::uuid().'.pdf'));

        if (! Str::endsWith(Str::lower($filename), '.pdf')) {
            $filename .= '.pdf';
        }

        return $filename;
    }

    private function statusUrl(string $jobUuid): string
    {
        return $this->urlGenerator->route('reports.dynamic-json.status', [
            'job_uuid' => $jobUuid,
        ]);
    }

    private function downloadUrl(string $jobUuid): string
    {
        return $this->urlGenerator->route('reports.dynamic-json.download', [
            'job_uuid' => $jobUuid,
        ]);
    }
}
