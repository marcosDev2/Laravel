<?php

namespace App\Http\Controllers\Crm;

use App\Actions\Crm\Empresa\CreateEmpresaAction;
use App\Actions\Crm\Empresa\UpdateEmpresaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\Empresa\StoreEmpresaRequest;
use App\Http\Requests\Crm\Empresa\UpdateEmpresaRequest;
use App\Http\Responses\DataResponse;
use App\Repositories\Crm\EmpresaRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EmpresaController extends Controller
{
    public function __construct(
        private readonly EmpresaRepository $repository,
        private readonly CreateEmpresaAction $createAction,
        private readonly UpdateEmpresaAction $updateAction
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $empresas = ($user
            ? $this->repository->allForUser($user)
            : $this->repository->all()
        )->map(fn ($empresa) => [
            'uuid' => $empresa->uuid,
            'name' => $empresa->pessoa->nome ?? $empresa->nome ?? null,
            'nome_fantasia' => $empresa->pessoa?->juridica?->nome_fantasia,
        ])->filter(fn ($empresa) => ! empty($empresa['uuid']) && ! empty($empresa['name']))->values();

        return response()->json(['data' => $empresas]);
    }

    public function listEmpresas(Request $request): JsonResponse
    {
        $limit = (int) $request->query('limit', 5);
        $limit = max(1, min($limit, 50));

        $user = $request->user();

        $empresas = ($user
            ? $this->repository->listEmpresasForUser($user, $limit)
            : $this->repository->listEmpresas($limit)
        )->map(fn ($pessoa) => [
            'uuid' => $pessoa->pessoaEmpresa?->uuid,
            'name' => $pessoa->nome,
            'nome_fantasia' => $pessoa->juridica?->nome_fantasia,
        ])->filter(fn ($item) => ! empty($item['uuid']))->all();

        return response()->json(['data' => $empresas]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();

        return DataResponse::make(
            $user ? $this->repository->findByUuidOrFailForUser($user, $uuid) : $this->repository->findByUuidOrFail($uuid)
        );
    }

    public function store(StoreEmpresaRequest $request): JsonResponse
    {
        try {
            $empresa = $this->createAction->execute($request->validated());

            return response()->json($empresa, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(string $uuid, UpdateEmpresaRequest $request): JsonResponse
    {
        try {
            $empresa = $this->updateAction->execute($uuid, $request->validated());

            return response()->json($empresa);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        $empresa = $this->repository->findByUuidOrFail($uuid);
        $empresa->delete();

        return response()->json(['message' => 'Empresa removida com sucesso.']);
    }
}
