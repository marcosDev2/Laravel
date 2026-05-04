<?php

use App\Http\Controllers\Auth\FirebaseNotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('notificacaoFirebase')->group(function () {
    Route::patch('/onChange', [FirebaseNotificationController::class, 'onChange'])->defaults('skip_permission', true);
    Route::get('/mensagem', [FirebaseNotificationController::class, 'index'])->defaults('skip_permission', true);
    Route::get('/mensagem/{id}', [FirebaseNotificationController::class, 'show'])->defaults('skip_permission', true);
    Route::patch('/updateTotalLeitura', [FirebaseNotificationController::class, 'updateTotalLeitura'])->defaults('skip_permission', true);
});
