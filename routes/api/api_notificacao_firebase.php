<?php

use App\Http\Controllers\Auth\FirebaseNotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('notificacaoFirebase')->group(function () {
    Route::patch('/onChange', [FirebaseNotificationController::class, 'onChange']);
    Route::get('/mensagem', [FirebaseNotificationController::class, 'index']);
    Route::get('/mensagem/{id}', [FirebaseNotificationController::class, 'show']);
    Route::patch('/updateTotalLeitura', [FirebaseNotificationController::class, 'updateTotalLeitura']);
});
