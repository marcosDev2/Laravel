<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ListFirebaseNotificationsAction;
use App\Actions\Auth\MarkAllFirebaseNotificationsReadAction;
use App\Actions\Auth\ShowFirebaseNotificationAction;
use App\Actions\Auth\UpdateFirebaseTokenAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateFirebaseTokenRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\Request;

class FirebaseNotificationController extends Controller
{
    public function __construct(
        private readonly UpdateFirebaseTokenAction $updateFirebaseTokenAction,
        private readonly ListFirebaseNotificationsAction $listNotificationsAction,
        private readonly ShowFirebaseNotificationAction $showNotificationAction,
        private readonly MarkAllFirebaseNotificationsReadAction $markAllReadAction,
    ) {
    }

    public function onChange(UpdateFirebaseTokenRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->updateFirebaseTokenAction->execute($user, $request->validated('fcm_token')));
    }

    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return PaginatedResponse::make($this->listNotificationsAction->execute($user, (int) $request->integer('per_page', 15)));
    }

    public function show(Request $request, string $id)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->showNotificationAction->execute($user, $id));
    }

    public function updateTotalLeitura(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->markAllReadAction->execute($user));
    }
}
