<?php

use App\Http\Controllers\Pessoa\EmpresaController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Pessoa\BandeiraController;
use App\Http\Controllers\Pessoa\ClassificacaoController;
use App\Http\Controllers\Pessoa\RedeController;
use App\Http\Controllers\Pessoa\QualificacaoSocioController;
use App\Http\Controllers\Pessoa\GrupoEmpresarialController;
use App\Http\Controllers\Pessoa\TmsController;

Route::prefix('pessoas')->group(function () {
    Route::apiResource('bandeiras', BandeiraController::class);
    Route::apiResource('classificacoes', ClassificacaoController::class)->parameters(['classificacoes' => 'classificacao']);
    Route::apiResource('redes', RedeController::class);
    Route::apiResource('qualificacao-socios', QualificacaoSocioController::class)->parameters(['qualificacao-socios' => 'qualificacao_socio']);
    Route::apiResource('grupos-empresariais', GrupoEmpresarialController::class)->parameters(['grupos-empresariais' => 'grupo_empresarial']);

    Route::apiResource('empresa', EmpresaController::class);
    Route::apiResource('tms', TmsController::class)->parameters(['tms' => 'tms']);
});
