<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\DynamicPdfRequest;
use App\Services\Reports\DynamicPdfService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\Response;

class DynamicPdfController extends Controller
{
    public function __construct(
        private readonly DynamicPdfService $dynamicPdfService,
    ) {}

    public function render(DynamicPdfRequest $request): Response
    {
        return $this->dynamicPdfService->handle($request->validated());
    }

    public function status(string $job_uuid): JsonResponse
    {
        return $this->dynamicPdfService->getJobStatus($job_uuid);
    }

    public function download(string $job_uuid): StreamedResponse|JsonResponse
    {
        return $this->dynamicPdfService->downloadJobResult($job_uuid);
    }
}
