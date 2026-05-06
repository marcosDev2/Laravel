<?php

use App\Http\Controllers\Posto\ConsultaLancamentoController;
use App\Http\Controllers\Posto\DocumentoDigitalController;
use App\Http\Controllers\Posto\TransportadoraController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('posto')->group(function () {
    Route::get('consulta-lancamento', [ConsultaLancamentoController::class, 'index']);
    Route::get('consulta-lancamento/resumo', [ConsultaLancamentoController::class, 'resumo']);
    Route::get('consulta-lancamento/{uuid}', [ConsultaLancamentoController::class, 'show']);
    Route::get('consulta-lancamento/{uuid}/logs', [ConsultaLancamentoController::class, 'logs']);
    Route::get('documentos-digitais', [DocumentoDigitalController::class, 'index']);
    Route::get('documentos-digitais/{uuid}/parcelas', [DocumentoDigitalController::class, 'parcelas']);
    Route::post('documentos-digitais/{uuid}/gerar-token', [DocumentoDigitalController::class, 'gerarToken']);
    Route::post('documentos-digitais/validar-token', [DocumentoDigitalController::class, 'validarToken']);
    Route::post('documentos-digitais/finalizar', [DocumentoDigitalController::class, 'finalizar']);
    Route::get('documentos-digitais/{uuid}', [DocumentoDigitalController::class, 'show']);
    Route::get('transportadoras', [TransportadoraController::class, 'index']);
    Route::get('transportadoras/{cpfCnpj}', [TransportadoraController::class, 'show']);
});
