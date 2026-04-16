<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\EmpresarialUserController;
use App\Http\Controllers\Auth\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/esqueci-senha', [AuthController::class, 'esqueciSenha'])->middleware('throttle:auth-password-cpf');
    Route::post('/redefinir-senha', [AuthController::class, 'redefinirSenha'])->middleware('throttle:auth-password-reset');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('throttle:auth-refresh');
    Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
    Route::middleware('auth:sanctum')->get('/me', [AuthController::class, 'me']);
    Route::middleware('auth:sanctum')->match(['put', 'patch'], '/me', [AuthController::class, 'updateMe']);
    Route::middleware('auth:sanctum')->get('/termos-uso/atual', [AuthController::class, 'termoUsoAtual']);
    Route::middleware('auth:sanctum')->post('/termos-uso/aceite', [AuthController::class, 'aceitarTermoUso']);
    Route::middleware('auth:sanctum')->get('/contextos-disponiveis', [AuthController::class, 'contextosDisponiveis']);
    Route::middleware('auth:sanctum')->post('/contexto-ativo', [AuthController::class, 'contextoAtivo']);
    Route::middleware('auth:sanctum')->get('/me/permissoes', [AuthController::class, 'mePermissoes']);
});

Route::middleware('auth:sanctum')->prefix('usuarios/empresarial')->group(function () {
    Route::get('/', [EmpresarialUserController::class, 'index']);
    Route::post('/', [EmpresarialUserController::class, 'store']);
    Route::get('/{id}', [EmpresarialUserController::class, 'show']);
    Route::match(['put', 'patch'], '/{id}', [EmpresarialUserController::class, 'update']);
    Route::put('/{id}/senha', [EmpresarialUserController::class, 'updatePassword']);
    Route::delete('/{id}', [EmpresarialUserController::class, 'destroy']);
    Route::get('/{id}/empresas', [EmpresarialUserController::class, 'empresas']);
});

Route::middleware('auth:sanctum')->prefix('usuarios')->group(function () {
    Route::post('/', [UserController::class, 'store']);
    Route::get('/', [UserController::class, 'index']);
    Route::get('/{id}', [UserController::class, 'show']);
    Route::match(['put', 'patch'], '/{id}', [UserController::class, 'update']);
    Route::put('/{id}/senha', [UserController::class, 'updatePassword']);
    Route::delete('/{id}', [UserController::class, 'destroy']);
    Route::put('/{id}/grupos-permissao', [UserController::class, 'syncGruposPermissao']);
    Route::put('/{id}/permissoes-negadas', [UserController::class, 'syncPermissoesNegadas']);
    Route::get('/{id}/permissoes', [UserController::class, 'permissoes']);
    Route::put('/{id}/grupos-empresariais', [UserController::class, 'syncGruposEmpresariais']);
    Route::put('/{id}/pessoas-juridicas-negadas', [UserController::class, 'syncPessoasJuridicasNegadas']);
    Route::get('/{id}/empresarial', [UserController::class, 'empresarial']);
    Route::put('/{id}/permissoes-design-negadas', [AuthController::class, 'syncPermissoesDesignNegadas']);
});
