<?php

use App\Http\Controllers\Logs\SystemLogController;
use Illuminate\Support\Facades\Route;

Route::prefix('logs')->group(function () {

    Route::get('/', [SystemLogController::class, 'index']);
});
