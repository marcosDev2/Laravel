<?php

namespace App\Http\Controllers\Posto;

use App\Http\Controllers\Controller;
use App\Http\Responses\PaginatedResponse;
use App\Services\Posto\ProtocoloService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ProtocoloController extends Controller
{
    public function __construct(private readonly ProtocoloService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);

        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        return PaginatedResponse::make($this->service->list($validated, $postoPessoaUuid));
    }

    public function resumo(Request $request): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);

        return response()->json($this->service->resumo($request->all(), $postoPessoaUuid));
    }

    public function criarItens(Request $request): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);

        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data_inicial' => ['sometimes', 'nullable', 'date'],
            'data_final' => ['sometimes', 'nullable', 'date', 'after_or_equal:data_inicial'],
            'produto' => ['sometimes', 'nullable', 'string', 'max:80'],
            'empresa_uuid' => ['sometimes', 'nullable', 'uuid'],
            'transportadora_uuid' => ['sometimes', 'nullable', 'uuid'],
            'tipo_documento_uuid' => ['sometimes', 'nullable', 'uuid'],
            'numero_doc' => ['sometimes', 'nullable', 'string', 'max:120'],
            'status' => ['sometimes', 'nullable'],
            'protocolo_uuid' => ['sometimes', 'nullable', 'uuid'],
        ]);

        return PaginatedResponse::make($this->service->createItems($validated, $postoPessoaUuid));
    }

    public function store(Request $request): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);
        $usuarioUuid = $this->resolveUsuarioUuid($request);

        $validated = $request->validate([
            'uuids' => ['required', 'array', 'min:1'],
            'uuids.*' => ['required', 'uuid'],
            'transportadora_uuid' => ['sometimes', 'nullable', 'uuid'],
            'remetente' => ['sometimes', 'nullable', 'string', 'max:255'],
            'observacoes' => ['sometimes', 'nullable', 'string'],
        ]);

        return response()->json($this->service->saveOpen($postoPessoaUuid, $usuarioUuid, $validated), Response::HTTP_CREATED);
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);
        $usuarioUuid = $this->resolveUsuarioUuid($request);

        $validated = $request->validate([
            'uuids' => ['required', 'array', 'min:1'],
            'uuids.*' => ['required', 'uuid'],
            'transportadora_uuid' => ['sometimes', 'nullable', 'uuid'],
            'remetente' => ['sometimes', 'nullable', 'string', 'max:255'],
            'observacoes' => ['sometimes', 'nullable', 'string'],
        ]);

        return response()->json($this->service->saveOpen($postoPessoaUuid, $usuarioUuid, $validated, $uuid));
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);

        return response()->json($this->service->show($uuid, $postoPessoaUuid));
    }

    public function cancelar(Request $request, string $uuid): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);
        $usuarioUuid = $this->resolveUsuarioUuid($request);

        $validated = $request->validate([
            'observacoes' => ['sometimes', 'nullable', 'string'],
        ]);

        return response()->json($this->service->cancel($uuid, $postoPessoaUuid, $usuarioUuid, $validated));
    }

    public function finalizar(Request $request): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);
        $usuarioUuid = $this->resolveUsuarioUuid($request);

        $validated = $request->validate([
            'uuids' => ['required', 'array', 'min:1'],
            'uuids.*' => ['required', 'uuid'],
            'transportadora_uuid' => ['sometimes', 'nullable', 'uuid'],
            'remetente' => ['sometimes', 'nullable', 'string', 'max:255'],
            'observacoes' => ['sometimes', 'nullable', 'string'],
            'protocolo_uuid' => ['sometimes', 'nullable', 'uuid'],
        ]);

        return response()->json($this->service->finalize($postoPessoaUuid, $usuarioUuid, $validated, true), Response::HTTP_CREATED);
    }

    public function semIdentificacao(Request $request): JsonResponse
    {
        $postoPessoaUuid = $this->resolvePostoContext($request);
        $usuarioUuid = $this->resolveUsuarioUuid($request);

        $validated = $request->validate([
            'uuids' => ['required', 'array', 'min:1'],
            'uuids.*' => ['required', 'uuid'],
            'transportadora_uuid' => ['sometimes', 'nullable', 'uuid'],
            'remetente' => ['required', 'string', 'max:255'],
            'observacoes' => ['sometimes', 'nullable', 'string'],
        ]);

        return response()->json($this->service->finalize($postoPessoaUuid, $usuarioUuid, $validated, false), Response::HTTP_CREATED);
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

    private function resolveUsuarioUuid(Request $request): string
    {
        $uuid = $request->user()?->uuid;

        if (! $uuid) {
            throw new HttpException(403, 'Usuario nao autenticado.');
        }

        return (string) $uuid;
    }
}
