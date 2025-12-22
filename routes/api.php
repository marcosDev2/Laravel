<?php

use Illuminate\Support\Facades\Route;

// outras rotas...
Route::get('/health', function () {
  return response()->json([
    'status' => 'ok',
    'service' => 'apromsnet-back',
    'timestamp' => now(),
  ]);
});
require __DIR__ . '/api/api_pessoas.php';
