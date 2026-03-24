<?php

use App\Http\Controllers\Shared\CampoPadraoController;
use App\Http\Controllers\Shared\FinanceiroCategoriaController as SharedFinanceiroCategoriaController;
use App\Http\Controllers\Shared\PessoaController as SharedPessoaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('shared')->group(function () {
    Route::apiResource('campos-padroes', CampoPadraoController::class)
        ->parameters(['campos-padroes' => 'campo_padrao']);
    Route::match(['put', 'patch'], 'campos-padroes', [CampoPadraoController::class, 'updateSingleton']);

    Route::get('pessoas', [SharedPessoaController::class, 'index']);
    Route::get('pessoas/{uuid}', [SharedPessoaController::class, 'show']);

    Route::get('financeiro-categorias', [SharedFinanceiroCategoriaController::class, 'index']);
    Route::get('financeiro-categorias/{uuid}', [SharedFinanceiroCategoriaController::class, 'show']);
});
