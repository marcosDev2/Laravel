<?php

namespace App\Http\Controllers\Posto;

use App\Actions\Posto\ListDocumentoDigitalParcelasAction;
use App\Actions\Posto\ListDocumentosDigitaisAction;
use App\Actions\Posto\ShowDocumentoDigitalAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Posto\DocumentoDigitalRequest;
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
