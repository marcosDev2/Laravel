<?php

use App\Http\Controllers\Faturamento\TabelaDeApoio\MotivoReprovacaoController;
use App\Http\Controllers\Faturamento\ParametroAppConsumo\ParametroAppConsumoDefaultController;
use App\Http\Controllers\Faturamento\ParametroAppConsumo\ParametroAppConsumoLimiteDiarioDefaultController;
use App\Http\Controllers\Faturamento\ParametroAppConsumo\ParametroAppConsumoLimiteDiarioPessoaController;
use App\Http\Controllers\Faturamento\ParametroAppConsumo\ParametroAppConsumoPessoaController;
use App\Http\Controllers\Faturamento\TabelaDeApoio\TipoDocumentoController;
use App\Http\Controllers\Faturamento\TabelaDeApoio\TipoDocumentoLiberadoController;
use App\Http\Controllers\Faturamento\Conferencia\ConferenciaController;
use App\Http\Controllers\Faturamento\FaturaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('faturamento')->group(function () {
    Route::prefix('tabela-de-apoio')->group(function () {
        Route::apiResource('motivos-reprovacao', MotivoReprovacaoController::class);
        Route::apiResource('tipos-documento', TipoDocumentoController::class)
            ->parameters(['tipos-documento' => 'uuid']);
        Route::apiResource('tipos-documento-liberados', TipoDocumentoLiberadoController::class)
            ->parameters(['tipos-documento-liberados' => 'uuid']);
    });

    Route::prefix('parametros-app-consumo')->group(function () {
        Route::apiResource('defaults', ParametroAppConsumoDefaultController::class)
            ->parameters(['defaults' => 'uuid']);
        Route::apiResource('pessoas', ParametroAppConsumoPessoaController::class)
            ->parameters(['pessoas' => 'uuid']);

        Route::prefix('limites-diarios')->group(function () {
            Route::apiResource('defaults', ParametroAppConsumoLimiteDiarioDefaultController::class)
                ->parameters(['defaults' => 'uuid']);
            Route::apiResource('pessoas', ParametroAppConsumoLimiteDiarioPessoaController::class)
                ->parameters(['pessoas' => 'uuid']);
        });
    });

    Route::get('conferencia', [ConferenciaController::class, 'index']);
    Route::get('conferencia/lancamentos/{uuid}', [ConferenciaController::class, 'show']);
    Route::match(['put', 'patch'], 'conferencia/lancamentos/{uuid}', [ConferenciaController::class, 'update']);
    Route::get('conferencia/lancamentos/{uuid}/logs', [ConferenciaController::class, 'logs']);

    Route::get('conferencia/lancamentos/{uuid}/anotacoes', [ConferenciaController::class, 'anotacoes']);
    Route::post('conferencia/lancamentos/{uuid}/anotacoes', [ConferenciaController::class, 'storeAnotacao']);
    Route::match(['put', 'patch'], 'conferencia/lancamentos/{uuid}/anotacoes/{anotacao}', [ConferenciaController::class, 'updateAnotacao']);
    Route::get('conferencia/lancamentos/{uuid}/anotacoes/{anotacao}', [ConferenciaController::class, 'showAnotacao']);
    Route::delete('conferencia/lancamentos/{uuid}/anotacoes/{anotacao}', [ConferenciaController::class, 'destroyAnotacao']);

    Route::post('conferencia/lancamentos/{uuid}/aprovar', [ConferenciaController::class, 'aprovar']);
    Route::post('conferencia/lancamentos/{uuid}/reprovar', [ConferenciaController::class, 'reprovar']);

    Route::get('faturas', [FaturaController::class, 'index']);
    Route::get('faturas/{uuid}', [FaturaController::class, 'show']);
    Route::post('faturas/gerar', [FaturaController::class, 'gerar']);
    Route::post('faturas/debug/checklist', [FaturaController::class, 'debugChecklist']);
    Route::post('faturas/{uuid}/enviar-email', [FaturaController::class, 'enviarEmail']);
});
