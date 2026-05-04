<?php

use App\Http\Controllers\Protocolo\LoteController;
use App\Http\Controllers\Protocolo\ProtocoloFluxoController;
use App\Http\Controllers\Protocolo\ProtocoloController;
use App\Http\Controllers\Protocolo\ProtocoloModuleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('protocolo')->group(function () {
    Route::get('health', [ProtocoloModuleController::class, 'health']);
    Route::get('codigos-barras/existe', [ProtocoloFluxoController::class, 'codigoBarrasExiste']);

    Route::apiResource('lotes', LoteController::class)
        ->parameters(['lotes' => 'uuid']);

    Route::apiResource('protocolos', ProtocoloController::class)
        ->parameters(['protocolos' => 'uuid']);

    Route::get('usuarios-internos', [ProtocoloFluxoController::class, 'usuariosInternos']);

    Route::get('recepcao', [ProtocoloFluxoController::class, 'recepcaoIndex']);
    Route::post('recepcao', [ProtocoloFluxoController::class, 'recepcaoStore']);
    Route::get('recepcao/{uuid}', [ProtocoloFluxoController::class, 'recepcaoShow']);
    Route::put('recepcao/{uuid}', [ProtocoloFluxoController::class, 'recepcaoUpdate']);

    Route::get('pre-triagem', [ProtocoloFluxoController::class, 'preTriagemIndex']);
    Route::get('pre-triagem/contexto', [ProtocoloFluxoController::class, 'preTriagemContexto']);
    Route::post('pre-triagem', [ProtocoloFluxoController::class, 'preTriagemStore']);
    Route::get('pre-triagem/{uuid}', [ProtocoloFluxoController::class, 'preTriagemShow']);
    Route::put('pre-triagem/{uuid}', [ProtocoloFluxoController::class, 'preTriagemUpdate']);

    Route::get('triagem', [ProtocoloFluxoController::class, 'triagemIndex']);
    Route::get('triagem/contexto', [ProtocoloFluxoController::class, 'triagemContexto']);
    Route::get('triagem/documentos-extras', [ProtocoloFluxoController::class, 'triagemDocumentosExtras']);
    Route::post('triagem', [ProtocoloFluxoController::class, 'triagemStore']);
    Route::get('triagem/{uuid}', [ProtocoloFluxoController::class, 'triagemShow']);
    Route::put('triagem/{uuid}', [ProtocoloFluxoController::class, 'triagemUpdate']);

    Route::get('pre-expedicao', [ProtocoloFluxoController::class, 'preExpedicaoIndex']);
    Route::post('pre-expedicao/por-ids', [ProtocoloFluxoController::class, 'preExpedicaoPorIds']);

    Route::get('expedicao', [ProtocoloFluxoController::class, 'expedicaoIndex']);
    Route::get('expedicao/contexto', [ProtocoloFluxoController::class, 'expedicaoContexto']);
    Route::get('expedicao/contexto/por-codigo', [ProtocoloFluxoController::class, 'expedicaoContextoPorCodigo']);
    Route::get('expedicao/documentos-extras', [ProtocoloFluxoController::class, 'expedicaoDocumentosExtras']);
    Route::post('expedicao', [ProtocoloFluxoController::class, 'expedicaoStore']);
    Route::post('expedicao/sem-identificacao', [ProtocoloFluxoController::class, 'expedicaoSemIdentificacao']);
    Route::get('expedicao/{uuid}', [ProtocoloFluxoController::class, 'expedicaoShow']);
    Route::put('expedicao/{uuid}', [ProtocoloFluxoController::class, 'expedicaoUpdate']);

    Route::get('finalizacao', [ProtocoloFluxoController::class, 'finalizacaoIndex']);
    Route::get('finalizacao/por-codigo', [ProtocoloFluxoController::class, 'finalizacaoBuscarPorCodigo']);
    Route::post('finalizacao/finalizar', [ProtocoloFluxoController::class, 'finalizar']);
    Route::post('finalizacao/registrar-chegada', [ProtocoloFluxoController::class, 'registrarChegada']);
});
