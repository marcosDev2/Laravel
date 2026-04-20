<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\DynamicExcelRequest;
use App\Services\Reports\JsonToExcelService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DynamicExcelController extends Controller
{
    public function __construct(
        private readonly JsonToExcelService $jsonToExcelService,
    ) {}

    public function export(DynamicExcelRequest $request): Response
    {
        return $this->jsonToExcelService->handle($request->validated());
    }

    public function status(string $job_uuid): JsonResponse
    {
        return $this->jsonToExcelService->getJobStatus($job_uuid);
    }

    public function download(string $job_uuid): StreamedResponse|JsonResponse
    {
        return $this->jsonToExcelService->downloadJobResult($job_uuid);
    }
}
