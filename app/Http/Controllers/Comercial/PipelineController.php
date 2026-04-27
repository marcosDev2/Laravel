<?php

namespace App\Http\Controllers\Comercial;

use App\Actions\Comercial\Pipeline\AdvancePipelineFunilAction;
use App\Actions\Comercial\Pipeline\CreatePipelineAction;
use App\Actions\Comercial\Pipeline\CreatePipelineAnotacaoAction;
use App\Actions\Comercial\Pipeline\CreatePipelineDocumentoAction;
use App\Actions\Comercial\Pipeline\CreatePipelineEmissaoDiretaAction;
use App\Actions\Comercial\Pipeline\CreatePipelineProdutoAction;
use App\Actions\Comercial\Pipeline\DeactivatePipelineAction;
use App\Actions\Comercial\Pipeline\DeletePipelineAction;
use App\Actions\Comercial\Pipeline\DeletePipelineContratoParticipanteAction;
use App\Actions\Comercial\Pipeline\DeletePipelineDocumentoAction;
use App\Actions\Comercial\Pipeline\DeletePipelineProdutoAction;
use App\Actions\Comercial\Pipeline\DownloadPipelineAnaliseCreditoAnexoAction;
use App\Actions\Comercial\Pipeline\DownloadPipelineAnotacaoAnexoAction;
use App\Actions\Comercial\Pipeline\DownloadPipelineDocumentoAction;
use App\Actions\Comercial\Pipeline\ListPipelineAction;
use App\Actions\Comercial\Pipeline\ListPipelineAnotacoesAction;
use App\Actions\Comercial\Pipeline\ListPipelineCadastradaAction;
use App\Actions\Comercial\Pipeline\ListPipelineContratoParticipantesAction;
use App\Actions\Comercial\Pipeline\ListPipelineDocumentosAction;
use App\Actions\Comercial\Pipeline\ListPipelineLogsAction;
use App\Actions\Comercial\Pipeline\ListPipelinePessoaAction;
use App\Actions\Comercial\Pipeline\ListTransacoesFunilAction;
use App\Actions\Comercial\Pipeline\PreviewPipelineContratoPdfAction;
use App\Actions\Comercial\Pipeline\PreviewPipelineEmailPdfAction;
use App\Actions\Comercial\Pipeline\SendPipelineEmailAction;
use App\Actions\Comercial\Pipeline\SendPipelineContratoAction;
use App\Actions\Comercial\Pipeline\ShowPipelineAction;
use App\Actions\Comercial\Pipeline\ShowPipelineAnotacaoAction;
use App\Actions\Comercial\Pipeline\UpsertPipelineContratoParticipantesAction;
use App\Actions\Comercial\Pipeline\UpsertPipelineParecerAltaDirecaoAction;
use App\Actions\Comercial\Pipeline\UpdatePipelineAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\Pipeline\AdvancePipelineFunilRequest;
use App\Http\Requests\Comercial\Pipeline\ListPipelineCadastradaRequest;
use App\Http\Requests\Comercial\Pipeline\ListPipelineRequest;
use App\Http\Requests\Comercial\Pipeline\ListPipelinePessoaRequest;
use App\Http\Requests\Comercial\Pipeline\SendPipelineEmailRequest;
use App\Http\Requests\Comercial\Pipeline\StorePipelineDocumentoRequest;
use App\Http\Requests\Comercial\Pipeline\StorePipelineAnotacaoRequest;
use App\Http\Requests\Comercial\Pipeline\StorePipelineProdutoRequest;
use App\Http\Requests\Comercial\Pipeline\StorePipelineEmissaoDiretaRequest;
use App\Http\Requests\Comercial\Pipeline\StorePipelineRequest;
use App\Http\Requests\Comercial\Pipeline\UpsertPipelineContratoParticipantesRequest;
use App\Http\Requests\Comercial\Pipeline\UpsertPipelineParecerAltaDirecaoRequest;
use App\Http\Requests\Comercial\Pipeline\UpdatePipelineRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PipelineController extends Controller
{
    public function __construct(
        private readonly ListPipelineAction $listAction,
        private readonly ListPipelineCadastradaAction $listCadastradaAction,
        private readonly ShowPipelineAction $showAction,
        private readonly CreatePipelineAction $createAction,
        private readonly CreatePipelineEmissaoDiretaAction $createEmissaoDiretaAction,
        private readonly UpdatePipelineAction $updateAction,
        private readonly UpsertPipelineParecerAltaDirecaoAction $upsertParecerAltaDirecaoAction,
        private readonly DeactivatePipelineAction $deactivateAction,
        private readonly DeletePipelineAction $deleteAction,
        private readonly DeletePipelineContratoParticipanteAction $deleteContratoParticipanteAction,
        private readonly AdvancePipelineFunilAction $advanceFunilAction,
        private readonly ListPipelinePessoaAction $listPessoaAction,
        private readonly ListTransacoesFunilAction $listTransacoesFunilAction,
        private readonly ListPipelineLogsAction $listLogsAction,
        private readonly ListPipelineAnotacoesAction $listAnotacoesAction,
        private readonly ListPipelineDocumentosAction $listDocumentosAction,
        private readonly ListPipelineContratoParticipantesAction $listContratoParticipantesAction,
        private readonly ShowPipelineAnotacaoAction $showAnotacaoAction,
        private readonly CreatePipelineAnotacaoAction $createAnotacaoAction,
        private readonly PreviewPipelineContratoPdfAction $previewPipelineContratoPdfAction,
        private readonly PreviewPipelineEmailPdfAction $previewPipelineEmailPdfAction,
        private readonly SendPipelineEmailAction $sendPipelineEmailAction,
        private readonly SendPipelineContratoAction $sendPipelineContratoAction,
        private readonly UpsertPipelineContratoParticipantesAction $upsertContratoParticipantesAction,
        private readonly DownloadPipelineAnaliseCreditoAnexoAction $downloadAnaliseCreditoAnexoAction,
        private readonly DownloadPipelineAnotacaoAnexoAction $downloadAnotacaoAnexoAction,
        private readonly CreatePipelineDocumentoAction $createDocumentoAction,
        private readonly DeletePipelineDocumentoAction $deleteDocumentoAction,
        private readonly DownloadPipelineDocumentoAction $downloadDocumentoAction,
        private readonly CreatePipelineProdutoAction $createProdutoAction,
        private readonly DeletePipelineProdutoAction $deleteProdutoAction
    ) {
    }

    public function index(ListPipelineRequest $request): JsonResponse
    {
        return PaginatedResponse::make($this->listAction->execute($request->validated()));
    }

    public function cadastradas(ListPipelineCadastradaRequest $request): JsonResponse
    {
        return PaginatedResponse::make($this->listCadastradaAction->execute($request->validated()));
    }

    public function show(string $uuid): JsonResponse
    {
        return response()->json($this->showAction->execute($uuid), 200, [], JSON_UNESCAPED_SLASHES);
    }

    public function store(StorePipelineRequest $request): JsonResponse
    {
        try {
            return response()->json($this->createAction->execute($request->validated()), Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function storeEmissaoDireta(StorePipelineEmissaoDiretaRequest $request): JsonResponse
    {
        try {
            return response()->json(
                $this->createEmissaoDiretaAction->execute($request->validated()),
                Response::HTTP_CREATED
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(UpdatePipelineRequest $request, string $uuid): JsonResponse
    {
        try {
            return response()->json($this->updateAction->execute($uuid, $request->validated()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function updateParecerAltaDirecao(
        UpsertPipelineParecerAltaDirecaoRequest $request,
        string $uuid
    ): JsonResponse {
        try {
            return response()->json($this->upsertParecerAltaDirecaoAction->execute($uuid, $request->validated()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        $this->deleteAction->execute($uuid);

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function deactivate(string $uuid): JsonResponse
    {
        return response()->json($this->deactivateAction->execute($uuid));
    }

    public function updateFunil(AdvancePipelineFunilRequest $request, string $uuid): JsonResponse
    {
        try {
            return response()->json($this->advanceFunilAction->execute($uuid, (int) $request->validated('funil')));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function pessoas(ListPipelinePessoaRequest $request): JsonResponse
    {
        return response()->json($this->listPessoaAction->execute($request->validated()));
    }

    public function transacoesFunil(string $uuid): JsonResponse
    {
        return response()->json($this->listTransacoesFunilAction->execute($uuid));
    }

    public function logs(string $uuid): JsonResponse
    {
        return response()->json($this->listLogsAction->execute($uuid));
    }

    public function anotacoes(string $uuid): JsonResponse
    {
        return response()->json($this->listAnotacoesAction->execute($uuid));
    }

    public function showAnotacao(string $uuid, string $anotacao): JsonResponse
    {
        return response()->json($this->showAnotacaoAction->execute($uuid, $anotacao));
    }

    public function documentos(string $uuid): JsonResponse
    {
        return response()->json($this->listDocumentosAction->execute($uuid));
    }

    public function contratoParticipantes(string $uuid): JsonResponse
    {
        return response()->json($this->listContratoParticipantesAction->execute($uuid));
    }

    public function upsertContratoParticipantes(
        UpsertPipelineContratoParticipantesRequest $request,
        string $uuid
    ): JsonResponse {
        try {
            return response()->json($this->upsertContratoParticipantesAction->execute($uuid, $request->validated()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function storeAnotacao(StorePipelineAnotacaoRequest $request, string $uuid): JsonResponse
    {
        return response()->json(
            $this->createAnotacaoAction->execute($uuid, $request->validated()),
            Response::HTTP_CREATED
        );
    }

    public function storeDocumento(StorePipelineDocumentoRequest $request, string $uuid): JsonResponse
    {
        try {
            return response()->json(
                $this->createDocumentoAction->execute($uuid, $request->validated()),
                Response::HTTP_CREATED
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function enviarEmail(SendPipelineEmailRequest $request, string $uuid): JsonResponse
    {
        try {
            return response()->json([
                'data' => $this->sendPipelineEmailAction->execute($uuid, $request->validated()),
            ]);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function enviarContrato(string $uuid): JsonResponse
    {
        try {
            return response()->json($this->sendPipelineContratoAction->execute($uuid));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function previewContratoPdf(string $uuid)
    {
        try {
            return $this->previewPipelineContratoPdfAction->execute($uuid);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function previewEmailPdf(Request $request, string $uuid, string $tipo)
    {
        $payload = $request->validate([
            'relacao_clientes_incluir_postos' => ['nullable', 'boolean'],
            'relacao_clientes_incluir_transportadoras' => ['nullable', 'boolean'],
        ], [
            'relacao_clientes_incluir_postos.boolean' => 'A flag de postos da relacao de clientes deve ser verdadeira ou falsa.',
            'relacao_clientes_incluir_transportadoras.boolean' => 'A flag de transportadoras da relacao de clientes deve ser verdadeira ou falsa.',
        ]);

        try {
            return $this->previewPipelineEmailPdfAction->execute($uuid, $tipo, $payload);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function downloadAnotacaoAnexo(string $uuid, string $anotacao, string $anexo)
    {
        return $this->downloadAnotacaoAnexoAction->execute($uuid, $anotacao, $anexo);
    }

    public function downloadAnaliseCreditoAnexo(string $uuid, string $anexo)
    {
        return $this->downloadAnaliseCreditoAnexoAction->execute($uuid, $anexo);
    }

    public function downloadDocumento(string $uuid, string $documento)
    {
        return $this->downloadDocumentoAction->execute($uuid, $documento);
    }

    public function storeProduto(StorePipelineProdutoRequest $request, string $uuid): JsonResponse
    {
        try {
            return response()->json(
                $this->createProdutoAction->execute($uuid, $request->validated()),
                Response::HTTP_CREATED
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroyDocumento(string $uuid, string $documento): JsonResponse
    {
        try {
            $this->deleteDocumentoAction->execute($uuid, $documento);

            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroyContratoParticipante(string $uuid, string $participante): JsonResponse
    {
        try {
            $this->deleteContratoParticipanteAction->execute($uuid, $participante);

            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroyProduto(string $uuid, string $produto): JsonResponse
    {
        try {
            $this->deleteProdutoAction->execute($uuid, $produto);

            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
