<?php

namespace App\Http\Controllers\Posto;

use App\Actions\Posto\ListDocumentoDigitalParcelasAction;
use App\Actions\Posto\ListDocumentosDigitaisAction;
use App\Actions\Posto\ShowDocumentoDigitalAction;
use App\Actions\Posto\ConsultaParcelasBeneficiadoAction;
use App\Actions\Posto\GenerateDocumentoDigitalTokenAction;
use App\Actions\Posto\ValidateDocumentoDigitalTokenAction;
use App\Actions\Posto\FinalizeDocumentoDigitalConsumptionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Posto\ConsultaParcelasBeneficiadoRequest;
use App\Http\Requests\Posto\DocumentoDigitalRequest;
use App\Http\Requests\Posto\GenerateDocumentoDigitalTokenRequest;
use App\Http\Requests\Posto\ValidateDocumentoDigitalTokenRequest;
use App\Http\Requests\Posto\FinalizeDocumentoDigitalConsumptionRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DocumentoDigitalController extends Controller
{
    public function __construct(
        private readonly ListDocumentosDigitaisAction $listAction,
        private readonly ShowDocumentoDigitalAction $showAction,
        private readonly ListDocumentoDigitalParcelasAction $parcelasAction,
        private readonly ConsultaParcelasBeneficiadoAction $consultaParcelasBeneficiadoAction,
        private readonly GenerateDocumentoDigitalTokenAction $generateTokenAction,
        private readonly ValidateDocumentoDigitalTokenAction $validateTokenAction,
        private readonly FinalizeDocumentoDigitalConsumptionAction $finalizeConsumptionAction,
    ) {}

    public function index(DocumentoDigitalRequest $request): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);
        $validated = $request->validated();
        $page = max(1, (int) ($validated['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($validated['per_page'] ?? 30)));

        return PaginatedResponse::make($this->listAction->execute($postoPessoaUuid, $validated, $page, $perPage));
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        return DataResponse::make($this->showAction->execute($uuid, $this->resolvePostoContext($request)));
    }

    public function parcelas(Request $request, string $uuid): JsonResponse
    {
        return DataResponse::make($this->parcelasAction->execute($uuid, $this->resolvePostoContext($request)));
    }

    public function consultaParcelasBeneficiado(ConsultaParcelasBeneficiadoRequest $request): JsonResponse
    {
        return DataResponse::make($this->consultaParcelasBeneficiadoAction->execute(
            $this->resolvePostoContext($request),
            $request->validated(),
        ));
    }

    public function gerarToken(GenerateDocumentoDigitalTokenRequest $request, string $uuid): JsonResponse
    {
        return response()->json($this->generateTokenAction->execute(
            $uuid,
            $this->resolvePostoContext($request),
            $request->user()?->uuid,
        ));
    }

    public function validarToken(ValidateDocumentoDigitalTokenRequest $request): JsonResponse
    {
        return response()->json($this->validateTokenAction->execute(
            $request->validated(),
            $this->resolvePostoContext($request),
        ));
    }

    public function finalizar(FinalizeDocumentoDigitalConsumptionRequest $request): JsonResponse
    {
        return response()->json($this->finalizeConsumptionAction->execute(
            $request->validated(),
            $this->resolvePostoContext($request),
            $request->user()?->uuid,
            $request->file('arquivos', []),
        ));
    }

    private function resolvePostoContext(Request $request): string
    {
        $user = $request->user();

        if ($user === null) {
            throw new HttpException(401, 'Unauthenticated.');
        }

        $token = $user->currentAccessToken();

        if (
            $token === null
            || $token->contexto_tipo_pessoa !== 'posto'
            || blank($token->contexto_pessoa_uuid)
        ) {
            throw new HttpException(403, 'Selecione um contexto de posto antes de continuar.');
        }

        return (string) $token->contexto_pessoa_uuid;
    }
}
