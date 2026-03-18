<?php

use App\Http\Controllers\Logs\SystemLogController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('logs')->group(function () {

    Route::get('/', [SystemLogController::class, 'index']);
});
