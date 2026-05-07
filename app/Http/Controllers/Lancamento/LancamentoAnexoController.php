<?php

namespace App\Http\Controllers\Lancamento;

use App\Actions\Lancamento\Anexos\DeleteLancamentoAnexosAction;
use App\Actions\Lancamento\Anexos\DownloadLancamentoAnexoAction;
use App\Actions\Lancamento\Anexos\ListLancamentoAnexosAction;
use App\Actions\Lancamento\Anexos\PreviewLancamentoAnexoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lancamento\DeleteLancamentoAnexosRequest;
use App\Http\Responses\DataResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LancamentoAnexoController extends Controller
{
    public function __construct(
        private readonly ListLancamentoAnexosAction $listAction,
        private readonly PreviewLancamentoAnexoAction $previewAction,
        private readonly DownloadLancamentoAnexoAction $downloadAction,
        private readonly DeleteLancamentoAnexosAction $deleteAction,
    ) {}

    public function index(string $uuid): JsonResponse
    {
        return DataResponse::make($this->listAction->execute($uuid));
    }

    public function preview(string $uuid, string $anexoUuid): StreamedResponse|BinaryFileResponse
    {
        return $this->previewAction->execute($uuid, $anexoUuid);
    }

    public function download(string $uuid, string $anexoUuid): StreamedResponse
    {
        return $this->downloadAction->execute($uuid, $anexoUuid);
    }

    public function destroy(DeleteLancamentoAnexosRequest $request, string $uuid): JsonResponse
    {
        $this->deleteAction->execute($uuid, (string) $request->validated('nome_original'));

        return response()->json([
            'message' => 'Anexo removido com sucesso.',
        ]);
    }
}
