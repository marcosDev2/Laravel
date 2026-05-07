<?php

use App\Http\Controllers\Lancamento\LancamentoAnexoController;
use App\Http\Controllers\Lancamento\CalcFreteController;
use App\Http\Controllers\Lancamento\EstornoTokenController;
use App\Http\Controllers\Lancamento\LancamentoController;
use App\Http\Controllers\Lancamento\LancamentoModuleController;
use App\Http\Controllers\Lancamento\Ciot\CiotController;
use App\Http\Controllers\Lancamento\IntegracaoTokenController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->post('calculo-frete', [CalcFreteController::class, 'store']);


Route::prefix('lancamento')->group(function () {
    Route::post('ciot', [CiotController::class, 'store'])
        ->middleware('integracao.access:CIOT,lancamento.ciot.store');
    Route::get('ciot/{ciot_numero}', [CiotController::class, 'show'])
        ->middleware('integracao.access:CIOT,lancamento.ciot.read');
    Route::post('ciot/{ciot_numero}/cancelar', [CiotController::class, 'cancel'])
        ->middleware('integracao.access:CIOT,lancamento.ciot.cancel');
    Route::post('ciot/{ciot_numero}/encerrar', [CiotController::class, 'close'])
        ->middleware('integracao.access:CIOT,lancamento.ciot.close');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('health', [LancamentoModuleController::class, 'health']);
        Route::post('/', [LancamentoController::class, 'store']);
        Route::post('estorno/token', [EstornoTokenController::class, 'store']);
        Route::patch('estorno/confirmar', [EstornoTokenController::class, 'confirm']);
        Route::get('{uuid}/anexos', [LancamentoAnexoController::class, 'index'])->name('lancamento.anexos.index');
        Route::delete('{uuid}/anexos', [LancamentoAnexoController::class, 'destroy'])->name('lancamento.anexos.destroy');
        Route::get('{uuid}/anexos/{anexoUuid}/preview', [LancamentoAnexoController::class, 'preview'])->name('lancamento.anexos.preview');
        Route::get('{uuid}/anexos/{anexoUuid}/download', [LancamentoAnexoController::class, 'download'])->name('lancamento.anexos.download');
        Route::patch('{lancamento_item_uuid}/editar', [LancamentoController::class, 'editar']);
        Route::post('{lancamento_item_uuid}/anexos', [LancamentoController::class, 'anexarArquivos']);
        Route::patch('{lancamento_item_uuid}/cancelar', [LancamentoController::class, 'cancelar']);

        Route::prefix('integracao-tokens')->group(function () {
            Route::get('/', [IntegracaoTokenController::class, 'index']);
            Route::post('/', [IntegracaoTokenController::class, 'store']);
            Route::get('{uuid}', [IntegracaoTokenController::class, 'show']);
            Route::delete('{uuid}', [IntegracaoTokenController::class, 'destroy']);
        });

    });
});
