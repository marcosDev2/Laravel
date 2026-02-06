<?php

namespace App\Http\Controllers\Crm;

use App\Actions\Crm\EnquadramentoFiscal\CreateEnquadramentoFiscalAction;
use App\Actions\Crm\EnquadramentoFiscal\UpdateEnquadramentoFiscalAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\EnquadramentoFiscal\StoreEnquadramentoFiscalRequest;
use App\Http\Requests\Crm\EnquadramentoFiscal\UpdateEnquadramentoFiscalRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Crm\EnquadramentoFiscalRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class EnquadramentoFiscalController extends Controller
{
    public function __construct(
        private readonly EnquadramentoFiscalRepository $repository,
        private readonly CreateEnquadramentoFiscalAction $createAction,
        private readonly UpdateEnquadramentoFiscalAction $updateAction
    ) {}

    public function index(): JsonResponse
    {
        $q = request()->query('q');
        $perPage = (int) request()->query('per_page', 15);

        return PaginatedResponse::make($this->repository->paginate($q, $perPage));
    }

    public function ativos(): JsonResponse
    {
        return response()->json($this->repository->ativos());
    }

    public function show(string $uuid): JsonResponse
    {
        return DataResponse::make($this->repository->findByUuidOrFail($uuid));
    }

    public function store(StoreEnquadramentoFiscalRequest $request): JsonResponse
    {
        try {
            $enquadramentoFiscal = $this->createAction->execute($request->validated());
            return response()->json($enquadramentoFiscal, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(string $uuid, UpdateEnquadramentoFiscalRequest $request): JsonResponse
    {
        try {
            $enquadramentoFiscal = $this->updateAction->execute($uuid, $request->validated());
            return response()->json($enquadramentoFiscal);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        $enquadramentoFiscal = $this->repository->findByUuidOrFail($uuid);
        $enquadramentoFiscal->delete();
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
