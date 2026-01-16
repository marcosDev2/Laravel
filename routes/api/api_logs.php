<?php

use App\Http\Controllers\Logs\SystemLogController;
use Illuminate\Support\Facades\Route;

Route::prefix('logs')->group(function () {

    Route::get('/', [SystemLogController::class, 'index']);

    Route::get('/{id}', [SystemLogController::class, 'show'])->whereNumber('id');

    Route::get('/registro/{uuid}', [SystemLogController::class, 'byRowUuid']);
});
