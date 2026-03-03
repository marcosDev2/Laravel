<?php

use App\Http\Controllers\Faturamento\TabelaDeApoio\MotivoReprovacaoController;
use App\Http\Controllers\Faturamento\TabelaDeApoio\TipoDocumentoController;
use Illuminate\Support\Facades\Route;

Route::prefix('faturamento')->group(function () {
    Route::prefix('tabela-de-apoio')->group(function () {
        Route::apiResource('motivos-reprovacao', MotivoReprovacaoController::class);
        Route::apiResource('tipos-documento', TipoDocumentoController::class);
    });
});
