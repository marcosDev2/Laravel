<?php

use App\Http\Controllers\Comercial\TabelaDeApoio\CanalOrigemController;
use App\Http\Controllers\Comercial\TabelaDeApoio\ConsultorVendaController;
use App\Http\Controllers\Comercial\TabelaDeApoio\PlanoPagamentoController;
use App\Http\Controllers\Comercial\TabelaDeApoio\ProdutoServicoController;
use App\Http\Controllers\Comercial\TabelaDeApoio\TipoFaturamentoController;
use App\Http\Controllers\Comercial\ComercialModuleController;
use Illuminate\Support\Facades\Route;

Route::prefix('comercial')->group(function () {
    Route::get('health', [ComercialModuleController::class, 'health']);

    Route::prefix('tabela-de-apoio')->group(function () {
        Route::apiResource('canais-origem', CanalOrigemController::class)
            ->parameters(['canais-origem' => 'uuid']);
        Route::apiResource('consultores-venda', ConsultorVendaController::class)
            ->parameters(['consultores-venda' => 'uuid']);
        Route::apiResource('planos-pagamento', PlanoPagamentoController::class)
            ->parameters(['planos-pagamento' => 'uuid']);
        Route::apiResource('produto-servicos', ProdutoServicoController::class)
            ->parameters(['produto-servicos' => 'uuid']);
        Route::apiResource('tipos-faturamento', TipoFaturamentoController::class)
            ->parameters(['tipos-faturamento' => 'uuid']);
    });
});
