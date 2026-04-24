<?php

use App\Http\Controllers\Auth\MobileRegisterInitController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile-register-init')->group(function () {
    Route::post('/pessoa-fisica/token', [MobileRegisterInitController::class, 'sendTokenPessoaFisica']);
    Route::post('/pessoa-juridica/token', [MobileRegisterInitController::class, 'sendTokenPessoaJuridica']);
    Route::post('/validar-token', [MobileRegisterInitController::class, 'validateToken']);
    Route::post('/verificar-cadastro', [MobileRegisterInitController::class, 'checkDocument']);
    Route::post('/verificar-email', [MobileRegisterInitController::class, 'checkEmail']);
    Route::post('/pessoa-fisica/cadastro', [MobileRegisterInitController::class, 'registerPessoaFisica']);
    Route::post('/pessoa-juridica/cadastro', [MobileRegisterInitController::class, 'registerPessoaJuridica']);
    Route::get('/documentos-requeridos', [MobileRegisterInitController::class, 'listRequirements']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/cadastro-reprovado/me', [MobileRegisterInitController::class, 'showRejectedMe']);
        Route::post('/cadastro-reprovado/documentos', [MobileRegisterInitController::class, 'resubmitRejected']);
        Route::post('/diagnostico/whatsapp', [MobileRegisterInitController::class, 'diagnoseWhatsApp']);

        Route::get('/usuarios', [MobileRegisterInitController::class, 'listUsers']);
        Route::get('/usuarios/{id}', [MobileRegisterInitController::class, 'showUser']);
        Route::patch('/usuarios/{id}/analise', [MobileRegisterInitController::class, 'reviewUser']);
        Route::post('/usuarios/{id}/documentos', [MobileRegisterInitController::class, 'uploadUserDocuments']);
        Route::get('/usuarios/{id}/documentos/{documento}/visualizar', [MobileRegisterInitController::class, 'visualizeUserDocument']);
        Route::get('/usuarios/{id}/documentos/{documento}/download', [MobileRegisterInitController::class, 'downloadUserDocument']);

        Route::get('/documentos-requeridos-admin', [MobileRegisterInitController::class, 'listRequirementsAdmin']);
        Route::post('/documentos-requeridos', [MobileRegisterInitController::class, 'storeRequirement']);
        Route::patch('/documentos-requeridos/{id}', [MobileRegisterInitController::class, 'updateRequirement']);
    });
});
