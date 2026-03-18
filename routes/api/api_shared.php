<?php

use App\Http\Controllers\Shared\CampoPadraoController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('shared')->group(function () {
    Route::apiResource('campos-padroes', CampoPadraoController::class)
        ->parameters(['campos-padroes' => 'campo_padrao']);
    Route::match(['put', 'patch'], 'campos-padroes', [CampoPadraoController::class, 'updateSingleton']);
});
