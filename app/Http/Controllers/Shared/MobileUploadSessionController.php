<?php

namespace App\Http\Controllers\Shared;

use App\Actions\Shared\MobileUploadSession\CreateMobileUploadSessionAction;
use App\Actions\Shared\MobileUploadSession\GetMobileUploadSessionFilesAction;
use App\Actions\Shared\MobileUploadSession\ShowMobileUploadSessionAction;
use App\Actions\Shared\MobileUploadSession\UploadMobileUploadSessionFilesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shared\MobileUploadSession\CreateMobileUploadSessionRequest;
use App\Http\Requests\Shared\MobileUploadSession\UploadMobileUploadSessionFilesRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpFoundation\Response;

class MobileUploadSessionController extends Controller
{
    public function store(
        CreateMobileUploadSessionRequest $request,
        CreateMobileUploadSessionAction $action,
    ): JsonResponse {
        $user = $request->user();

        if (!$user instanceof User) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        return response()->json(
            $action->execute($request->validated(), $user),
            Response::HTTP_CREATED
        );
    }

    public function show(string $sessionId, ShowMobileUploadSessionAction $action): JsonResponse
    {
        try {
            return response()->json($action->execute($sessionId));
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Sessao de upload mobile nao encontrada.'], Response::HTTP_NOT_FOUND);
        }
    }

    public function files(string $sessionId, GetMobileUploadSessionFilesAction $action): JsonResponse
    {
        try {
            return response()->json($action->execute($sessionId), Response::HTTP_OK);
        } catch (NotFoundHttpException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (GoneHttpException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_GONE);
        } catch (ConflictHttpException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_CONFLICT);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }
    }

    public function uploadFiles(
        UploadMobileUploadSessionFilesRequest $request,
        string $sessionId,
        UploadMobileUploadSessionFilesAction $action,
    ): JsonResponse {
        try {
            return response()->json(
                $action->execute($sessionId, $request->file('files', [])),
                Response::HTTP_OK
            );
        } catch (NotFoundHttpException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (GoneHttpException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_GONE);
        } catch (ConflictHttpException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_CONFLICT);
        }
    }
}
