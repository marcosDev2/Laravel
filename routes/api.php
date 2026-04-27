<?php

use Illuminate\Support\Facades\Route;

require __DIR__.'/api/reports.php';
require __DIR__.'/api/api_crm.php';
require __DIR__.'/api/api_controladoria.php';
require __DIR__.'/api/api_faturamento.php';
require __DIR__.'/api/api_shared.php';
require __DIR__.'/api/api_logs.php';
require __DIR__.'/api/api_auth.php';
require __DIR__.'/api/api_notificacao_firebase.php';
require __DIR__.'/api/api_autorizacao.php';
require __DIR__.'/api/api_protocolo.php';
require __DIR__.'/api/api_comercial.php';
require __DIR__.'/api/api_lancamento.php';
require __DIR__.'/api/api_posto.php';
require __DIR__.'/api/api_mobile_register_init.php';

// outras rotas...
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'apromsnet-back',
        'timestamp' => now(),
    ]);
});
