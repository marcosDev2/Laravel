<?php

use App\Http\Controllers\Shared\BancoController;
use App\Http\Controllers\Shared\CampoPadraoController;
use App\Http\Controllers\Shared\EmpresaController;
use App\Http\Controllers\Shared\FinanceiroCategoriaController;
use App\Http\Controllers\Shared\GrupoEmpresarialGrupoController as SharedGrupoEmpresarialGrupoController;
use App\Http\Controllers\Shared\MobileUploadSessionController;
use App\Http\Controllers\Shared\PessoaController as SharedPessoaController;
use App\Http\Controllers\Shared\PermissaoGrupoController as SharedPermissaoGrupoController;
use App\Http\Controllers\Shared\ProdutoServicoController as SharedProdutoServicoController;
use Illuminate\Support\Facades\Route;

Route::prefix('shared')->group(function () {
    Route::get('mobile-upload-sessions/{sessionId}', [MobileUploadSessionController::class, 'show']);
    Route::get('mobile-upload-sessions/{sessionId}/files', [MobileUploadSessionController::class, 'files']);
    Route::post('mobile-upload-sessions/{sessionId}/files', [MobileUploadSessionController::class, 'uploadFiles']);
});

Route::middleware('auth:sanctum')->prefix('shared')->group(function () {
    Route::apiResource('campos-padroes', CampoPadraoController::class)
        ->parameters(['campos-padroes' => 'campo_padrao']);
    Route::match(['put', 'patch'], 'campos-padroes', [CampoPadraoController::class, 'updateSingleton']);

    Route::get('pessoas', [SharedPessoaController::class, 'index']);
    Route::get('pessoas/{uuid}', [SharedPessoaController::class, 'show']);

    Route::get('bancos', [BancoController::class, 'index']);
    Route::get('bancos/{uuid}', [BancoController::class, 'show']);

    Route::get('empresas', [EmpresaController::class, 'index']);
    Route::get('empresas/{uuid}', [EmpresaController::class, 'show']);

    Route::get('financeiro-categorias', [FinanceiroCategoriaController::class, 'index']);
    Route::get('financeiro-categorias/{uuid}', [FinanceiroCategoriaController::class, 'show']);

    Route::get('autorizacao/grupos-permissoes/select', [SharedPermissaoGrupoController::class, 'select']);
    Route::get('autorizacao/grupos-empresariais/select', [SharedGrupoEmpresarialGrupoController::class, 'select']);
    Route::get('autorizacao/grupos-empresariais/{id}/empresas', [SharedGrupoEmpresarialGrupoController::class, 'showEmpresas']);

    Route::post('mobile-upload-sessions', [MobileUploadSessionController::class, 'store']);

    Route::get('produto-servicos', [SharedProdutoServicoController::class, 'index']);
    Route::get('produto-servicos/{uuid}', [SharedProdutoServicoController::class, 'show']);
});
