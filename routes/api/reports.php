<?php

use App\Http\Controllers\DynamicExcelController;
use App\Http\Controllers\DynamicPdfController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')
    ->prefix('reports/dynamic-json')
    ->controller(DynamicPdfController::class)
    ->group(function () {
        // Fluxo ativo no momento: geração síncrona via POST /render.
        // Enquanto o time trabalhar apenas com o modo sync, mantemos
        // somente esta rota exposta no contrato HTTP.
        Route::post('render', 'render')->name('reports.dynamic-json.render');

        // Rotas do fluxo assíncrono mantidas desativadas temporariamente.
        // Quando o módulo voltar a operar com queue/status/download, basta
        // reabilitar estas duas rotas sem refazer a camada de serviço.
        // Route::get('jobs/{job_uuid}', 'status')
        //     ->whereUuid('job_uuid')
        //     ->name('reports.dynamic-json.status');
        // Route::get('jobs/{job_uuid}/download', 'download')
        //     ->whereUuid('job_uuid')
        //     ->name('reports.dynamic-json.download');
    });

Route::middleware('auth:sanctum')
    ->prefix('reports/dynamic-json/excel')
    ->controller(DynamicExcelController::class)
    ->group(function () {
        // Fluxo ativo no momento: exportação síncrona via POST /export.
        // Enquanto o time trabalhar apenas com o modo sync, mantemos
        // somente esta rota exposta no contrato HTTP.
        Route::post('export', 'export')->name('reports.dynamic-json.excel.export');

        // Rotas do fluxo assíncrono mantidas desativadas temporariamente.
        // Quando o módulo voltar a operar com queue/status/download, basta
        // reabilitar estas duas rotas sem refazer a camada de serviço.
        // Route::get('jobs/{job_uuid}', 'status')
        //     ->whereUuid('job_uuid')
        //     ->name('reports.dynamic-json.excel.status');
        // Route::get('jobs/{job_uuid}/download', 'download')
        //     ->whereUuid('job_uuid')
        //     ->name('reports.dynamic-json.excel.download');
    });
