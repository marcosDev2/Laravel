<?php

namespace App\Http\Controllers\Comercial;

use App\Actions\Comercial\SocioDocumento\DownloadSocioDocumentoAction;
use App\Actions\Comercial\SocioDocumento\ListSocioDocumentoAction;
use App\Actions\Comercial\SocioDocumento\UpsertSocioDocumentoAction;
use App\Actions\Comercial\SocioDocumento\VisualizarSocioDocumentoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\SocioDocumento\UpsertSocioDocumentoRequest;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SocioDocumentoController extends Controller
{
    public function __construct(
        private readonly ListSocioDocumentoAction $listAction,
        private readonly UpsertSocioDocumentoAction $upsertAction,
        private readonly VisualizarSocioDocumentoAction $visualizarAction,
        private readonly DownloadSocioDocumentoAction $downloadAction
    ) {
    }

    public function index(string $socio_uuid): JsonResponse
    {
        try {
            return response()->json($this->listAction->execute($socio_uuid));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function upsert(UpsertSocioDocumentoRequest $request, string $socio_uuid): JsonResponse
    {
        try {
            return response()->json($this->upsertAction->execute($socio_uuid, $request->validated()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function visualizar(string $socio_uuid, string $documento_uuid): StreamedResponse
    {
        return $this->visualizarAction->execute($socio_uuid, $documento_uuid);
    }

    public function download(string $socio_uuid, string $documento_uuid): StreamedResponse
    {
        return $this->downloadAction->execute($socio_uuid, $documento_uuid);
    }
}
