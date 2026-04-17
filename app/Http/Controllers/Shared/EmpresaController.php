<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Http\Responses\DataResponse;
use App\Repositories\Crm\EmpresaRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmpresaController extends Controller
{
    public function __construct(
        private readonly EmpresaRepository $repository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $empresas = ($user
            ? $this->repository->allForUser($user)
            : $this->repository->all()
        )->map(fn ($empresa) => $this->transformEmpresa($empresa))
            ->filter(fn ($empresa) => ! empty($empresa['uuid']) && ! empty($empresa['name']))
            ->values();

        return response()->json(['data' => $empresas]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();

        $empresa = $user
            ? $this->repository->findByIdentifierOrFailForUser($user, $uuid)
            : $this->repository->findByIdentifierOrFail($uuid);

        return DataResponse::make($this->transformEmpresa($empresa));
    }

    private function transformEmpresa($empresa): array
    {
        return [
            'uuid' => $empresa->pessoa_uuid,
            'empresa_uuid' => $empresa->uuid,
            'name' => $empresa->pessoa->nome ?? $empresa->nome ?? null,
            'nome_fantasia' => $empresa->pessoa?->juridica?->nome_fantasia,
        ];
    }
}
