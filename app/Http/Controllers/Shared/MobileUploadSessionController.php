<?php

namespace App\Http\Controllers\Shared;

use App\Actions\Shared\MobileUploadSession\CreateMobileUploadSessionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shared\MobileUploadSession\CreateMobileUploadSessionRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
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
}
