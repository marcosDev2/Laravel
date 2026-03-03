<?php

use App\Http\Controllers\Faturamento\TabelaDeApoio\MotivoReprovacaoController;
use App\Http\Controllers\Faturamento\TabelaDeApoio\TipoDocumentoController;
use App\Http\Controllers\Faturamento\Conferencia\ConferenciaController;
use Illuminate\Support\Facades\Route;

Route::prefix('faturamento')->group(function () {
    Route::prefix('tabela-de-apoio')->group(function () {
        Route::apiResource('motivos-reprovacao', MotivoReprovacaoController::class);
        Route::apiResource('tipos-documento', TipoDocumentoController::class)
            ->parameters(['tipos-documento' => 'uuid']);
    });

    Route::get('conferencia', [ConferenciaController::class, 'index']);
    Route::get('conferencia/lancamentos/{uuid}', [ConferenciaController::class, 'show']);
    Route::post('conferencia/lancamentos/{uuid}/aprovar', [ConferenciaController::class, 'aprovar']);
    Route::post('conferencia/lancamentos/{uuid}/reprovar', [ConferenciaController::class, 'reprovar']);

});
