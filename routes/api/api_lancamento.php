<?php

use App\Http\Controllers\Lancamento\LancamentoController;
use App\Http\Controllers\Lancamento\LancamentoModuleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('lancamento')->group(function () {
    Route::get('health', [LancamentoModuleController::class, 'health']);
    Route::post('/', [LancamentoController::class, 'store']);
    Route::patch('{lancamento_item_uuid}/editar', [LancamentoController::class, 'editar']);
    Route::post('{lancamento_item_uuid}/anexos', [LancamentoController::class, 'anexarArquivos']);
    Route::patch('{lancamento_item_uuid}/cancelar', [LancamentoController::class, 'cancelar']);
});
