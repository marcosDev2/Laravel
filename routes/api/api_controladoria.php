<?php

use App\Http\Controllers\Controladoria\PlanoDeContasController;
use App\Http\Controllers\Controladoria\HistoricoController;
use Illuminate\Support\Facades\Route;

Route::prefix('controladoria')->group(function () {
    Route::apiResource('plano-de-contas', PlanoDeContasController::class);
    Route::apiResource('historicos', HistoricoController::class);
});