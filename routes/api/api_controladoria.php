<?php

use App\Http\Controllers\Controladoria\CentroDeCustoController;
use App\Http\Controllers\Controladoria\PlanoDeContasController;
use App\Http\Controllers\Controladoria\HistoricoController;
use App\Http\Controllers\Controladoria\OperacaoPadraoController;
use App\Http\Controllers\Controladoria\OperacaoPadraoEmpresaController;
use Illuminate\Support\Facades\Route;

Route::prefix('controladoria')->group(function () {
    Route::apiResource('plano-de-contas', PlanoDeContasController::class);
    // Enum list for historico types
    Route::get('historicos/tipos', [HistoricoController::class, 'tipos']);
    Route::apiResource('historicos', HistoricoController::class);
    Route::apiResource('centro-de-custos', CentroDeCustoController::class);

    Route::get('operacoes-padrao', [OperacaoPadraoController::class, 'index']);
    // Route::get('operacoes-padrao-empresas', [OperacaoPadraoEmpresaController::class, 'indexAll']);
    Route::get('operacoes-padrao/{operacao_padrao}/empresas', [OperacaoPadraoEmpresaController::class, 'index']);
    Route::post('operacoes-padrao-empresas', [OperacaoPadraoEmpresaController::class, 'store']);
    Route::patch('operacoes-padrao-empresas/{operacao_padrao_empresa}', [OperacaoPadraoEmpresaController::class, 'update']);
    Route::delete('operacoes-padrao-empresas/{operacao_padrao_empresa}', [OperacaoPadraoEmpresaController::class, 'destroy']);
});