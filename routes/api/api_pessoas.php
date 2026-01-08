<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Pessoa\BandeiraController;
use App\Http\Controllers\Pessoa\ClassificacaoController;
use App\Http\Controllers\Pessoa\RedeController;

Route::prefix('pessoas')->group(function () {
    Route::apiResource('bandeiras', BandeiraController::class);
    Route::apiResource('classificacoes', ClassificacaoController::class);
    Route::apiResource('redes', RedeController::class);
});
