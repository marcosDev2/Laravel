<?php

use App\Http\Controllers\Autorizacao\GrupoEmpresarialGrupoController;
use App\Http\Controllers\Autorizacao\GrupoEmpresarialTipoPessoaPermitidoController;
use App\Http\Controllers\Autorizacao\PermissaoController;
use App\Http\Controllers\Autorizacao\PermissaoDesignController;
use App\Http\Controllers\Autorizacao\PermissaoGrupoController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('autorizacao')->group(function () {

    // Permissões (read-only)
    Route::get('permissoes', [PermissaoController::class, 'index']);

    // Permissões de Design
    Route::prefix('design-permissoes')->group(function () {
        Route::get('/', [PermissaoDesignController::class, 'index']);
        Route::post('/', [PermissaoDesignController::class, 'store']);
        Route::get('/{id}', [PermissaoDesignController::class, 'show']);
        Route::patch('/{id}', [PermissaoDesignController::class, 'update']);
        Route::delete('/{id}', [PermissaoDesignController::class, 'destroy']);
        Route::put('/{id}/grupos', [PermissaoDesignController::class, 'syncGrupos']);
    });

    // Grupos de Permissão
    Route::prefix('grupos-permissoes')->group(function () {
        Route::get('/', [PermissaoGrupoController::class, 'index']);
        Route::get('/select', [PermissaoGrupoController::class, 'lista']);
        Route::post('/permissoes-preview', [PermissaoGrupoController::class, 'previewPermissoes']);
        Route::post('/', [PermissaoGrupoController::class, 'store']);
        Route::get('/{id}', [PermissaoGrupoController::class, 'show']);
        Route::patch('/{id}', [PermissaoGrupoController::class, 'update']);
        Route::delete('/{id}', [PermissaoGrupoController::class, 'destroy']);
        Route::get('/{id}/permissoes', [PermissaoGrupoController::class, 'showPermissoes']);
        Route::put('/{id}/permissoes', [PermissaoGrupoController::class, 'syncPermissoes']);
        Route::put('/{id}/permissoes-design', [PermissaoGrupoController::class, 'syncPermissoesDesign']);
    });

    // Grupos Empresariais
    Route::prefix('grupos-empresariais')->group(function () {
        Route::get('/', [GrupoEmpresarialGrupoController::class, 'index']);
        Route::get('/select', [GrupoEmpresarialGrupoController::class, 'lista']);
        Route::post('/empresas', [GrupoEmpresarialGrupoController::class, 'empresasPorGruposEmpresariais']);
        Route::prefix('tipos-pessoas')->group(function () {
            Route::get('/', [GrupoEmpresarialTipoPessoaPermitidoController::class, 'index']);
            Route::get('/select', [GrupoEmpresarialTipoPessoaPermitidoController::class, 'lista']);
            Route::get('/colunas-validacao', [GrupoEmpresarialTipoPessoaPermitidoController::class, 'listaColunasValidacao']);
            Route::get('/{tipoUuid}/empresas', [GrupoEmpresarialGrupoController::class, 'listaEmpresasDisponiveis']);
            Route::post('/', [GrupoEmpresarialTipoPessoaPermitidoController::class, 'store']);
            Route::get('/{id}', [GrupoEmpresarialTipoPessoaPermitidoController::class, 'show']);
            Route::put('/{id}', [GrupoEmpresarialTipoPessoaPermitidoController::class, 'update']);
            Route::delete('/{id}', [GrupoEmpresarialTipoPessoaPermitidoController::class, 'destroy']);
        });
        Route::post('/', [GrupoEmpresarialGrupoController::class, 'store']);
        Route::get('/{id}', [GrupoEmpresarialGrupoController::class, 'show']);
        Route::put('/{id}', [GrupoEmpresarialGrupoController::class, 'update']);
        Route::delete('/{id}', [GrupoEmpresarialGrupoController::class, 'destroy']);
        Route::put('/{id}/empresas', [GrupoEmpresarialGrupoController::class, 'syncEmpresas']);
    });

});
