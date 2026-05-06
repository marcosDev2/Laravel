<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\MobileRegisterInit\ListMobileDocumentRequirementsAction;
use App\Actions\Auth\MobileRegisterInit\ListMyMobileRegisterBankAccountsAction;
use App\Actions\Auth\MobileRegisterInit\ListMyMobileRegisterPixKeysAction;
use App\Actions\Auth\MobileRegisterInit\ListMyMobileRegisterReleasedDocumentsAction;
use App\Actions\Auth\MobileRegisterInit\ListConsumptionPaymentTypesAction;
use App\Actions\Auth\MobileRegisterInit\ConsumeMyMobileRegisterReleasedDocumentAction;
use App\Actions\Auth\MobileRegisterInit\ShowMyReleasedDocumentConsumptionParametersAction;
use App\Actions\Auth\MobileRegisterInit\ShowMyConsumptionDailyLimitAction;
use App\Actions\Auth\MobileRegisterInit\ListMobileRegisterUsersAction;
use App\Actions\Auth\MobileRegisterInit\CheckMobileRegisterDocumentAction;
use App\Actions\Auth\MobileRegisterInit\CheckMobileRegisterEmailAction;
use App\Actions\Auth\MobileRegisterInit\DiagnoseWhatsAppWebhookAction;
use App\Actions\Auth\MobileRegisterInit\DownloadMobileRegisterDocumentAction;
use App\Actions\Auth\MobileRegisterInit\RegisterMobileRegisterUserAction;
use App\Actions\Auth\MobileRegisterInit\ResubmitRejectedMobileRegisterAction;
use App\Actions\Auth\MobileRegisterInit\ReviewMobileRegisterUserAction;
use App\Actions\Auth\MobileRegisterInit\SendMobileRegisterTokenAction;
use App\Actions\Auth\MobileRegisterInit\ShowMobileRegisterUserAction;
use App\Actions\Auth\MobileRegisterInit\ShowRejectedMobileRegisterMeAction;
use App\Actions\Auth\MobileRegisterInit\StoreMobileDocumentRequirementAction;
use App\Actions\Auth\MobileRegisterInit\SyncMyMobileRegisterBankAccountsAction;
use App\Actions\Auth\MobileRegisterInit\SyncMyMobileRegisterPixKeysAction;
use App\Actions\Auth\MobileRegisterInit\UpdateMobileDocumentRequirementAction;
use App\Actions\Auth\MobileRegisterInit\UploadAdminMobileRegisterDocumentsAction;
use App\Actions\Auth\MobileRegisterInit\ValidateMobileRegisterTokenAction;
use App\Actions\Auth\MobileRegisterInit\VisualizeMobileRegisterDocumentAction;
use App\Enums\TipoPagamentoConsumo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\MobileRegisterInit\CheckDocumentRequest;
use App\Http\Requests\Auth\MobileRegisterInit\CheckEmailRequest;
use App\Http\Requests\Auth\MobileRegisterInit\ConsumeMyReleasedDocumentRequest;
use App\Http\Requests\Auth\MobileRegisterInit\ListUsersRequest;
use App\Http\Requests\Auth\MobileRegisterInit\RegisterPessoaFisicaRequest;
use App\Http\Requests\Auth\MobileRegisterInit\RegisterPessoaJuridicaRequest;
use App\Http\Requests\Auth\MobileRegisterInit\ResubmitRejectedDocumentsRequest;
use App\Http\Requests\Auth\MobileRegisterInit\ReviewUserRequest;
use App\Http\Requests\Auth\MobileRegisterInit\SendTokenRequest;
use App\Http\Requests\Auth\MobileRegisterInit\StoreDocumentRequirementRequest;
use App\Http\Requests\Auth\MobileRegisterInit\ShowMyReleasedDocumentConsumptionParametersRequest;
use App\Http\Requests\Auth\MobileRegisterInit\SyncMyBankAccountsRequest;
use App\Http\Requests\Auth\MobileRegisterInit\SyncMyPixKeysRequest;
use App\Http\Requests\Auth\MobileRegisterInit\UpdateDocumentRequirementRequest;
use App\Http\Requests\Auth\MobileRegisterInit\UploadUserDocumentsRequest;
use App\Http\Requests\Auth\MobileRegisterInit\ValidateTokenRequest;
use App\Http\Requests\Auth\MobileRegisterInit\WhatsAppDiagnosticRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Auth\MobileRegisterRepository;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MobileRegisterInitController extends Controller
{
    public function __construct(
        private readonly SendMobileRegisterTokenAction $sendTokenAction,
        private readonly ValidateMobileRegisterTokenAction $validateTokenAction,
        private readonly CheckMobileRegisterDocumentAction $checkDocumentAction,
        private readonly DiagnoseWhatsAppWebhookAction $diagnoseWhatsAppWebhookAction,
        private readonly RegisterMobileRegisterUserAction $registerAction,
        private readonly ListMobileRegisterUsersAction $listUsersAction,
        private readonly ShowMobileRegisterUserAction $showUserAction,
        private readonly CheckMobileRegisterEmailAction $checkEmailAction,
        private readonly ReviewMobileRegisterUserAction $reviewUserAction,
        private readonly ShowRejectedMobileRegisterMeAction $showRejectedMeAction,
        private readonly ResubmitRejectedMobileRegisterAction $resubmitRejectedAction,
        private readonly ListMyMobileRegisterBankAccountsAction $listMyBankAccountsAction,
        private readonly SyncMyMobileRegisterBankAccountsAction $syncMyBankAccountsAction,
        private readonly ListMyMobileRegisterPixKeysAction $listMyPixKeysAction,
        private readonly SyncMyMobileRegisterPixKeysAction $syncMyPixKeysAction,
        private readonly ListMyMobileRegisterReleasedDocumentsAction $listMyReleasedDocumentsAction,
        private readonly ListConsumptionPaymentTypesAction $listConsumptionPaymentTypesAction,
        private readonly ConsumeMyMobileRegisterReleasedDocumentAction $consumeMyReleasedDocumentAction,
        private readonly ShowMyReleasedDocumentConsumptionParametersAction $showMyReleasedDocumentConsumptionParametersAction,
        private readonly ShowMyConsumptionDailyLimitAction $showMyConsumptionDailyLimitAction,
        private readonly ListMobileDocumentRequirementsAction $listRequirementsAction,
        private readonly StoreMobileDocumentRequirementAction $storeRequirementAction,
        private readonly UpdateMobileDocumentRequirementAction $updateRequirementAction,
        private readonly UploadAdminMobileRegisterDocumentsAction $uploadDocumentsAction,
        private readonly VisualizeMobileRegisterDocumentAction $visualizeDocumentAction,
        private readonly DownloadMobileRegisterDocumentAction $downloadDocumentAction,
        private readonly MobileRegisterRepository $repository,
    ) {
    }

    public function sendTokenPessoaFisica(SendTokenRequest $request)
    {
        return DataResponse::make($this->sendTokenAction->execute($request->validated(), 'PF'));
    }

    public function sendTokenPessoaJuridica(SendTokenRequest $request)
    {
        return DataResponse::make($this->sendTokenAction->execute($request->validated(), 'PJ'));
    }

    public function validateToken(ValidateTokenRequest $request)
    {
        return DataResponse::make($this->validateTokenAction->execute($request->validated()));
    }

    public function checkDocument(CheckDocumentRequest $request)
    {
        return DataResponse::make($this->checkDocumentAction->execute($request->validated('documento')));
    }

    public function checkEmail(CheckEmailRequest $request)
    {
        return DataResponse::make($this->checkEmailAction->execute($request->validated('email')));
    }

    public function diagnoseWhatsApp(WhatsAppDiagnosticRequest $request)
    {
        return DataResponse::make($this->diagnoseWhatsAppWebhookAction->execute($request->validated()));
    }

    public function registerPessoaFisica(RegisterPessoaFisicaRequest $request)
    {
        return DataResponse::make($this->registerAction->execute($request->validated(), $request->allFiles(), 'PF'), 201);
    }

    public function registerPessoaJuridica(RegisterPessoaJuridicaRequest $request)
    {
        return DataResponse::make($this->registerAction->execute($request->validated(), $request->allFiles(), 'PJ'), 201);
    }

    public function listUsers(ListUsersRequest $request)
    {
        $perPage = (int) ($request->validated()['per_page'] ?? 15);

        return PaginatedResponse::make($this->listUsersAction->execute($request->validated(), $perPage));
    }

    public function showUser(string $id)
    {
        return DataResponse::make($this->showUserAction->execute($id));
    }

    public function reviewUser(string $id, ReviewUserRequest $request)
    {
        /** @var \App\Models\User $actor */
        $actor = $request->user();

        return DataResponse::make($this->reviewUserAction->execute($id, $request->validated(), $actor));
    }

    public function showRejectedMe(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->showRejectedMeAction->execute($user));
    }

    public function resubmitRejected(ResubmitRejectedDocumentsRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->resubmitRejectedAction->execute($user, $request->validated(), $request->allFiles()));
    }

    public function listMyBankAccounts(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->listMyBankAccountsAction->execute($user));
    }

    public function syncMyBankAccounts(SyncMyBankAccountsRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->syncMyBankAccountsAction->execute($user, $request->validated()));
    }

    public function listMyPixKeys(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->listMyPixKeysAction->execute($user));
    }

    public function listMyReleasedDocuments(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->listMyReleasedDocumentsAction->execute($user));
    }

    public function showMyConsumptionDailyLimit(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->showMyConsumptionDailyLimitAction->execute($user));
    }

    public function consumeMyReleasedDocument(ConsumeMyReleasedDocumentRequest $request, string $lancamentoItemUuid)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->consumeMyReleasedDocumentAction->execute(
            $user,
            $lancamentoItemUuid,
            $request->validated('peso_chegada'),
            $request->validated('valor_consumo'),
            TipoPagamentoConsumo::from((string) $request->validated('tipo_pagamento')),
            $request->validated('pix_uuid'),
            $request->validated('dado_bancario_uuid'),
        ), 201);
    }

    public function showMyReleasedDocumentConsumptionParameters(ShowMyReleasedDocumentConsumptionParametersRequest $request, string $lancamentoItemUuid)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->showMyReleasedDocumentConsumptionParametersAction->execute(
            $user,
            $lancamentoItemUuid,
        ));
    }

    public function syncMyPixKeys(SyncMyPixKeysRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return DataResponse::make($this->syncMyPixKeysAction->execute($user, $request->validated()));
    }

    public function listRequirements(Request $request)
    {
        return DataResponse::make($this->listRequirementsAction->execute($request->query('tipo_pessoa')));
    }

    public function listConsumptionPaymentTypes()
    {
        return DataResponse::make($this->listConsumptionPaymentTypesAction->execute());
    }

    public function listRequirementsAdmin(Request $request)
    {
        $perPage = (int) $request->integer('per_page', 15);

        return PaginatedResponse::make($this->repository->paginateRequirements($perPage, $request->all()));
    }

    public function storeRequirement(StoreDocumentRequirementRequest $request)
    {
        return DataResponse::make($this->storeRequirementAction->execute($request->validated()), 201);
    }

    public function updateRequirement(string $id, UpdateDocumentRequirementRequest $request)
    {
        return DataResponse::make($this->updateRequirementAction->execute($id, $request->validated()));
    }

    public function uploadUserDocuments(string $id, UploadUserDocumentsRequest $request)
    {
        /** @var \App\Models\User $actor */
        $actor = $request->user();

        return DataResponse::make($this->uploadDocumentsAction->execute($id, $request->validated(), $request->allFiles(), $actor), 201);
    }

    public function visualizeUserDocument(string $id, string $documento): StreamedResponse
    {
        return $this->visualizeDocumentAction->executeForProfile($id, $documento);
    }

    public function downloadUserDocument(string $id, string $documento): StreamedResponse
    {
        return $this->downloadDocumentAction->executeForProfile($id, $documento);
    }
}
