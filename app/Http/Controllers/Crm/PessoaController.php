<?php

namespace App\Http\Controllers\Crm;

use App\Actions\Crm\Pessoa\CreatePessoaAction;
use App\Actions\Crm\Pessoa\UpdatePessoaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\Pessoa\StorePessoaRequest;
use App\Http\Requests\Crm\Pessoa\UpdatePessoaRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Crm\Pessoa\PessoaRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PessoaController extends Controller
{
    public function __construct(
        private readonly PessoaRepository $repository,
        private readonly CreatePessoaAction $createAction,
        private readonly UpdatePessoaAction $updateAction
    ) {}

    public function index(): JsonResponse
    {
        $perPage = (int) request()->query('per_page', 15);
        
        // Filtros de busca (múltiplos simultâneos)
        $searchFilters = [];
        $searchFields = ['nome', 'cpf_cnpj', 'ruc'];
        foreach ($searchFields as $field) {
            $value = request()->query($field);
            if ($value) {
                $searchFilters[$field] = $value;
            }
        }
        
        // Filtros diretos via query params
        $possibleFilters = ['cliente', 'fornecedor', 'frota', 'motorista', 'transportadora', 'posto', 'prospect', 'socio', 'pf_pj', 'ativo'];
        $filters = [];
        foreach ($possibleFilters as $filter) {
            $value = request()->query($filter);
            if ($value !== null) {
                $filters[$filter] = $value === 'true' ? true : ($value === 'false' ? false : $value);
            }
        }
        
        // Filtros via 'tipo' (para compatibilidade)
        $tipo = request()->query('tipo');
        if ($tipo) {
            $filters[$tipo] = true;
        }

        return PaginatedResponse::make($this->repository->paginate($searchFilters, $filters, $perPage));
    }

    public function listEmpresas(): JsonResponse
    {
        $limit = (int) request()->query('limit', 5);
        $limit = max(1, min($limit, 50));

        $empresas = $this->repository->listEmpresas($limit)
            ->map(fn($empresa) => [
                'uuid' => $empresa->empresa_uuid,
                'empresa_uuid' => $empresa->empresa_uuid,
                'pessoa_uuid' => $empresa->pessoa_uuid,
                'name' => $empresa->nome,
            ])
            // ->filter(fn($item) => !empty($item['uuid']))
            ->all();

        return response()->json(['data' => $empresas]);
    }

    public function show(string $uuid): JsonResponse
    {
        $pessoa = $this->repository->findByUuidOrFail($uuid);
        return DataResponse::make($pessoa);
    }

    public function store(StorePessoaRequest $request): JsonResponse
    {
        try {
            $pessoa = $this->createAction->execute($request->validated());
            return response()->json($pessoa, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(string $uuid, UpdatePessoaRequest $request): JsonResponse
    {
        try {
            $pessoa = $this->updateAction->execute($uuid, $request->validated());
            return response()->json($pessoa);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        $pessoa = $this->repository->findByUuidOrFail($uuid);
        $pessoa->delete();
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
