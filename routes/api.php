<?php

use Illuminate\Support\Facades\Route;
require __DIR__ . '/api/api_pessoas.php';
require __DIR__ . '/api/api_controladoria.php';
require __DIR__ . '/api/api_logs.php';

// outras rotas...
Route::get('/health', function () {
  return response()->json([
    'status' => 'ok',
    'service' => 'apromsnet-back',
    'timestamp' => now(),
  ]);
});
