<?php

namespace App\Http\Controllers\Crm;

use App\Actions\Crm\Upload\UploadFileAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\Upload\UploadFileRequest;
use App\Http\Responses\DataResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class UploadController extends Controller
{
    public function __construct(
        private readonly UploadFileAction $uploadAction
    ) {}

    public function upload(UploadFileRequest $request): JsonResponse
    {
        try {
            $result = $this->uploadAction->execute(
                $request->file('arquivo'),
                $request->input('pasta')
            );

            return response()->json($result, Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro ao fazer upload do arquivo.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}