<?php

namespace App\Http\Controllers\Pessoa;

use App\Actions\Pessoa\Pessoa\CreatePessoaAction;
use App\Actions\Pessoa\Pessoa\UpdatePessoaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pessoa\Pessoa\StorePessoaRequest;
use App\Http\Requests\Pessoa\Pessoa\UpdatePessoaRequest;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Pessoa\Pessoa\PessoaRepository;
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
        $q = request()->query('q');
        $perPage = (int) request()->query('per_page', 15);
        $tipo = request()->query('tipo'); // cliente, fornecedor, transportadora, etc.
        
        $filters = [];
        if ($tipo) {
            $filters[$tipo] = true;
        }

        return PaginatedResponse::make($this->repository->paginate($q, $filters, $perPage));
    }

    public function listEmpresas(): JsonResponse
    {
        $limit = (int) request()->query('limit', 5);
        $limit = max(1, min($limit, 50));

        $empresas = $this->repository->listEmpresas($limit)
            ->map(fn($pessoa) => [
                'uuid' => $pessoa->empresa?->uuid,
                'name' => $pessoa->nome,
            ])
            ->filter(fn($item) => !empty($item['uuid']))
            ->all();

        return response()->json(['data' => $empresas]);
    }

    public function show(string $uuid): JsonResponse
    {
        $pessoa = $this->repository->findByUuidOrFail($uuid);
        return response()->json($pessoa->load([
            'pessoaFisica',
            'pessoaJuridica',
            'pessoaPosto',
            'pessoaTransportadora',
            'pessoaMotorista',
            'pessoaSocio',
            'enderecos',
            'telefones',
            'emails',
            'contatos',
            'dadosBancarios',
            'grupoEmpresarial',
            'classificacao',
            'regiao',
        ]));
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
