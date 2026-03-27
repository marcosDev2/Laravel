<?php

use App\Http\Controllers\Lancamento\FreteController;
use App\Http\Controllers\Lancamento\LancamentoModuleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('lancamento')->group(function () {
    Route::get('health', [LancamentoModuleController::class, 'health']);
    Route::post('frete', [FreteController::class, 'store']);
});
