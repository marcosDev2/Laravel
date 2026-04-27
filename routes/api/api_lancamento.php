<?php

use App\Http\Controllers\Lancamento\LancamentoController;
use App\Http\Controllers\Lancamento\LancamentoModuleController;
use App\Http\Controllers\Lancamento\Ciot\CiotController;
use App\Http\Controllers\Lancamento\IntegracaoAcessoController;
use App\Http\Controllers\Lancamento\IntegracaoTokenController;
use Illuminate\Support\Facades\Route;


Route::prefix('lancamento')->group(function () {
    Route::post('ciot', [CiotController::class, 'store'])
        ->middleware('integracao.access:CIOT,lancamento.ciot.store');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('health', [LancamentoModuleController::class, 'health']);
        Route::post('/', [LancamentoController::class, 'store']);
        Route::patch('{lancamento_item_uuid}/editar', [LancamentoController::class, 'editar']);
        Route::post('{lancamento_item_uuid}/anexos', [LancamentoController::class, 'anexarArquivos']);
        Route::patch('{lancamento_item_uuid}/cancelar', [LancamentoController::class, 'cancelar']);

        Route::prefix('integracao-acessos')->group(function () {
            Route::get('/', [IntegracaoAcessoController::class, 'index']);
            Route::post('/', [IntegracaoAcessoController::class, 'store']);
            Route::get('{uuid}', [IntegracaoAcessoController::class, 'show']);
            Route::match(['put', 'patch'], '{uuid}', [IntegracaoAcessoController::class, 'update']);
            Route::delete('{uuid}', [IntegracaoAcessoController::class, 'destroy']);
            Route::post('{uuid}/gerar-token', [IntegracaoAcessoController::class, 'generateToken']);
        });

        Route::prefix('integracao-tokens')->group(function () {
            Route::get('/', [IntegracaoTokenController::class, 'index']);
            Route::post('/', [IntegracaoTokenController::class, 'store']);
            Route::get('{uuid}', [IntegracaoTokenController::class, 'show']);
            Route::delete('{uuid}', [IntegracaoTokenController::class, 'destroy']);
        });

    });
});
