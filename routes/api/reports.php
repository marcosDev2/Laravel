<?php

use App\Http\Controllers\DynamicPdfController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')
    ->prefix('reports/dynamic-json')
    ->controller(DynamicPdfController::class)
    ->group(function () {
        Route::post('render', 'render')->name('reports.dynamic-json.render');
        Route::get('jobs/{job_uuid}', 'status')
            ->whereUuid('job_uuid')
            ->name('reports.dynamic-json.status');
        Route::get('jobs/{job_uuid}/download', 'download')
            ->whereUuid('job_uuid')
            ->name('reports.dynamic-json.download');
    });
