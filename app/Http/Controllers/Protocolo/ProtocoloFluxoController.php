<?php

namespace App\Http\Controllers\Protocolo;

use App\Http\Controllers\Controller;
use App\Http\Responses\PaginatedResponse;
use App\Services\Protocolo\ProtocoloFlowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtocoloFluxoController extends Controller
{
    public function __construct(private readonly ProtocoloFlowService $service)
    {
    }

    public function recepcaoIndex(Request $request): JsonResponse
    {
        return PaginatedResponse::make($this->service->listByStatus(['RECEPCIONADO'], $request->all()));
    }

    public function codigoBarrasExiste(Request $request): JsonResponse
    {
        $data = $request->validate([
            'codigo' => ['required', 'string', 'regex:/^\d{13}$/'],
        ]);

        return response()->json($this->service->codigoBarrasExiste($data['codigo']));
    }

    public function recepcaoStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'quantidade_total' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'via_recebimento' => ['sometimes', 'nullable', 'string', 'max:100'],
            'nome_entregador' => ['sometimes', 'nullable', 'string', 'max:255'],
            'documento_entregador' => ['sometimes', 'nullable', 'string', 'max:20'],
            'funcionario_responsavel_uuid' => ['sometimes', 'nullable', 'uuid', 'exists:' . config('database.default') . '.auth.usuario,uuid'],
            'observacoes' => ['sometimes', 'nullable', 'string'],
            'envelopes_identificados' => ['required', 'array', 'min:1'],
            'envelopes_identificados.*' => ['string', 'regex:/^\d{13}$/'],
        ]);

        return response()->json($this->service->createRecepcao($data), Response::HTTP_CREATED);
    }

    public function recepcaoShow(string $uuid): JsonResponse
    {
        return response()->json($this->service->showByUuid($uuid) ?? ['data' => null]);
    }

    public function recepcaoUpdate(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'quantidade_total' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'via_recebimento' => ['sometimes', 'nullable', 'string', 'max:100'],
            'nome_entregador' => ['sometimes', 'nullable', 'string', 'max:255'],
            'documento_entregador' => ['sometimes', 'nullable', 'string', 'max:20'],
            'funcionario_responsavel_uuid' => ['sometimes', 'nullable', 'uuid', 'exists:' . config('database.default') . '.auth.usuario,uuid'],
            'observacoes' => ['sometimes', 'nullable', 'string'],
            'envelopes_identificados' => ['sometimes', 'array', 'min:1'],
            'envelopes_identificados.*' => ['string', 'regex:/^\d{13}$/'],
            'identificado' => ['sometimes', 'boolean'],
        ]);

        return response()->json($this->service->updateRecepcao($uuid, $data));
    }

    public function usuariosInternos(Request $request): JsonResponse
    {
        $data = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $this->resolveContextoEmpresaUuid($request);

        return PaginatedResponse::make(
            $this->service->listUsuariosInternos($data)
        );
    }

    public function preTriagemIndex(Request $request): JsonResponse
    {
        return PaginatedResponse::make($this->service->listByStatus(['RECEPCIONADO', 'PRE_TRIAGEM'], $request->all()));
    }

    public function preTriagemContexto(Request $request): JsonResponse
    {
        return response()->json($this->service->contexto($request->all()));
    }

    public function preTriagemStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'item_uuid' => ['sometimes', 'nullable', 'uuid'],
            'lote_codigo' => ['sometimes', 'nullable', 'string', 'max:80'],
            'origem' => ['sometimes', 'nullable', 'string', 'max:100'],
            'entregador' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data_recebimento' => ['sometimes', 'nullable', 'date'],
            'envelopes_registrados' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'anexos' => ['sometimes', 'nullable', 'array'],
        ]);

        return response()->json($this->service->createPreTriagem($data), Response::HTTP_CREATED);
    }

    public function preTriagemShow(string $uuid): JsonResponse
    {
        return response()->json($this->service->showByUuid($uuid) ?? ['data' => null]);
    }

    public function preTriagemUpdate(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'item_uuid' => ['sometimes', 'nullable', 'uuid'],
            'lote_codigo' => ['sometimes', 'nullable', 'string', 'max:80'],
            'origem' => ['sometimes', 'nullable', 'string', 'max:100'],
            'entregador' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data_recebimento' => ['sometimes', 'nullable', 'date'],
            'envelopes_registrados' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'anexos' => ['sometimes', 'nullable', 'array'],
        ]);

        return response()->json($this->service->updatePreTriagem($uuid, $data));
    }

    public function triagemIndex(Request $request): JsonResponse
    {
        return PaginatedResponse::make($this->service->listByStatus(['TRIAGEM'], $request->all()));
    }

    public function triagemContexto(Request $request): JsonResponse
    {
        return response()->json($this->service->contexto($request->all()));
    }

    public function triagemDocumentosExtras(Request $request): JsonResponse
    {
        return response()->json($this->service->documentosExtras($request->all()));
    }

    public function triagemStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'codigo' => ['sometimes', 'nullable', 'string', 'max:80'],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'remetente' => ['sometimes', 'nullable', 'string', 'max:255'],
            'documents' => ['sometimes', 'nullable', 'array'],
        ]);

        return response()->json($this->service->createTriagem($data), Response::HTTP_CREATED);
    }

    public function triagemShow(string $uuid): JsonResponse
    {
        return response()->json($this->service->showByUuid($uuid) ?? ['data' => null]);
    }

    public function triagemUpdate(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'codigo' => ['sometimes', 'nullable', 'string', 'max:80'],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'remetente' => ['sometimes', 'nullable', 'string', 'max:255'],
            'documents' => ['sometimes', 'nullable', 'array'],
        ]);

        return response()->json($this->service->updateTriagem($uuid, $data));
    }

    public function preExpedicaoIndex(Request $request): JsonResponse
    {
        return PaginatedResponse::make($this->service->listPreExpedicao($request->all()));
    }

    public function preExpedicaoPorIds(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'uuid'],
        ]);

        return response()->json($this->service->preExpedicaoPorIds($data['ids']));
    }

    public function expedicaoIndex(Request $request): JsonResponse
    {
        return PaginatedResponse::make($this->service->listExpedicao($request->all()));
    }

    public function expedicaoContexto(Request $request): JsonResponse
    {
        return response()->json($this->service->contexto($request->all()));
    }

    public function expedicaoContextoPorCodigo(Request $request): JsonResponse
    {
        $data = $request->validate([
            'codigo' => ['sometimes', 'nullable', 'string', 'max:80'],
        ]);

        return response()->json($this->service->buscarPorCodigo((string) ($data['codigo'] ?? '')) ?? ['data' => null]);
    }

    public function expedicaoDocumentosExtras(Request $request): JsonResponse
    {
        return response()->json($this->service->documentosExtras($request->all()));
    }

    public function expedicaoStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'codigo' => ['sometimes', 'nullable', 'string', 'max:80'],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'documents' => ['sometimes', 'nullable', 'array'],
            'transportadora_uuid' => ['sometimes', 'nullable', 'uuid', 'exists:' . config('database.default') . '.crm.transportadora,pessoa_uuid'],
            'quantidade_documentos' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ]);

        return response()->json($this->service->createExpedicao($data), Response::HTTP_CREATED);
    }

    public function expedicaoSemIdentificacao(Request $request): JsonResponse
    {
        $data = $request->validate([
            'remetente' => ['sometimes', 'nullable', 'string', 'max:255'],
            'observacoes' => ['sometimes', 'nullable', 'string'],
        ]);

        return response()->json($this->service->createExpedicaoSemIdentificacao($data), Response::HTTP_CREATED);
    }

    public function expedicaoShow(string $uuid): JsonResponse
    {
        return response()->json($this->service->showByUuid($uuid) ?? ['data' => null]);
    }

    public function expedicaoUpdate(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'codigo' => ['sometimes', 'nullable', 'string', 'max:80'],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'documents' => ['sometimes', 'nullable', 'array'],
            'transportadora_uuid' => ['sometimes', 'nullable', 'uuid', 'exists:' . config('database.default') . '.crm.transportadora,pessoa_uuid'],
            'quantidade_documentos' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'finalizado_em' => ['sometimes', 'nullable', 'date'],
        ]);

        return response()->json($this->service->updateExpedicao($uuid, $data));
    }

    public function finalizacaoIndex(Request $request): JsonResponse
    {
        return PaginatedResponse::make($this->service->listFinalizacao($request->all()));
    }

    public function finalizacaoBuscarPorCodigo(Request $request): JsonResponse
    {
        $data = $request->validate([
            'codigo' => ['required', 'string', 'max:80'],
        ]);

        return response()->json($this->service->buscarPorCodigo($data['codigo']) ?? ['data' => null]);
    }

    private function resolveContextoEmpresaUuid(Request $request): string
    {
        $token = $request->user()?->currentAccessToken();

        abort_if(
            $token === null
                || $token->contexto_tipo_pessoa !== 'empresa'
                || blank($token->contexto_pessoa_uuid),
            Response::HTTP_FORBIDDEN,
            'Selecione um contexto de empresa antes de continuar.'
        );

        return (string) $token->contexto_pessoa_uuid;
    }

    public function finalizar(Request $request): JsonResponse
    {
        $data = $request->validate([
            'uuids' => ['required', 'array', 'min:1'],
            'uuids.*' => ['required', 'uuid'],
        ]);

        return response()->json($this->service->finalizar($data['uuids']));
    }

    public function registrarChegada(Request $request): JsonResponse
    {
        $data = $request->validate([
            'codes' => ['required', 'array', 'min:1'],
            'codes.*' => ['required', 'string'],
        ]);

        return response()->json($this->service->registrarChegada($data['codes']));
    }
}
