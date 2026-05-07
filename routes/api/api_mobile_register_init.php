<?php

use App\Http\Controllers\Auth\MobileRegisterInitController;
use App\Http\Controllers\Shared\BancoController as SharedBancoController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile-register-init')->group(function () {
    Route::post('/pessoa-fisica/token', [MobileRegisterInitController::class, 'sendTokenPessoaFisica'])->defaults('skip_permission', true);
    Route::post('/pessoa-juridica/token', [MobileRegisterInitController::class, 'sendTokenPessoaJuridica'])->defaults('skip_permission', true);
    Route::post('/validar-token', [MobileRegisterInitController::class, 'validateToken'])->defaults('skip_permission', true);
    Route::post('/verificar-cadastro', [MobileRegisterInitController::class, 'checkDocument'])->defaults('skip_permission', true);
    Route::post('/verificar-email', [MobileRegisterInitController::class, 'checkEmail'])->defaults('skip_permission', true);
    Route::post('/pessoa-fisica/cadastro', [MobileRegisterInitController::class, 'registerPessoaFisica'])->defaults('skip_permission', true);
    Route::post('/pessoa-juridica/cadastro', [MobileRegisterInitController::class, 'registerPessoaJuridica'])->defaults('skip_permission', true);
    Route::get('/documentos-requeridos', [MobileRegisterInitController::class, 'listRequirements'])->defaults('skip_permission', true);
    Route::get('/tipos-pagamento-consumo', [MobileRegisterInitController::class, 'listConsumptionPaymentTypes'])->defaults('skip_permission', true);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/bancos', [SharedBancoController::class, 'index'])->defaults('skip_permission', true);
        Route::get('/me/dados-bancarios', [MobileRegisterInitController::class, 'listMyBankAccounts'])->defaults('skip_permission', true);
        Route::patch('/me/dados-bancarios', [MobileRegisterInitController::class, 'syncMyBankAccounts'])->defaults('skip_permission', true);
        Route::get('/me/pix', [MobileRegisterInitController::class, 'listMyPixKeys'])->defaults('skip_permission', true);
        Route::get('/me/max-consumo-dia', [MobileRegisterInitController::class, 'showMyConsumptionDailyLimit'])->defaults('skip_permission', true);
        Route::get('/me/documentos-liberados', [MobileRegisterInitController::class, 'listMyReleasedDocuments'])->defaults('skip_permission', true);
        Route::get('/me/documentos-liberados/{lancamento_item_uuid}/parametros-consumo', [MobileRegisterInitController::class, 'showMyReleasedDocumentConsumptionParameters'])->defaults('skip_permission', true);
        Route::post('/me/documentos-liberados/{lancamento_item_uuid}/consumir', [MobileRegisterInitController::class, 'consumeMyReleasedDocument'])->defaults('skip_permission', true);
        Route::patch('/me/pix', [MobileRegisterInitController::class, 'syncMyPixKeys'])->defaults('skip_permission', true);
        Route::get('/cadastro-reprovado/me', [MobileRegisterInitController::class, 'showRejectedMe'])->defaults('skip_permission', true);
        Route::post('/cadastro-reprovado/documentos', [MobileRegisterInitController::class, 'resubmitRejected'])->defaults('skip_permission', true);
        Route::post('/diagnostico/whatsapp', [MobileRegisterInitController::class, 'diagnoseWhatsApp'])->defaults('skip_permission', true);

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
