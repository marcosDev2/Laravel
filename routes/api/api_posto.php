<?php

use App\Http\Controllers\Posto\ConsultaLancamentoController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('posto')->group(function () {
    Route::get('consulta-lancamento', [ConsultaLancamentoController::class, 'index']);
});
