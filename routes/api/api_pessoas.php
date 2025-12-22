<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Pessoa\BandeiraController;

Route::prefix('pessoas')->group(function () {
    Route::apiResource('bandeiras', BandeiraController::class);
});
