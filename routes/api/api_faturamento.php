<?php

use App\Http\Controllers\Faturamento\TabelaDeApoio\MotivoReprovacaoController;
use Illuminate\Support\Facades\Route;

Route::prefix('faturamento')->group(function () {
    Route::prefix('tabela-de-apoio')->group(function () {
        Route::apiResource('motivos-reprovacao', MotivoReprovacaoController::class);
    });
});
