<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Crm\Cidade\CidadeRepository;
use Illuminate\Http\JsonResponse;

class CidadeController extends Controller
{
    public function __construct(
        private readonly CidadeRepository $repository
    ) {}

    public function index(): JsonResponse
    {
        $q = request()->query('q');
        $estadoUuid = request()->query('estado_uuid');
        $perPage = (int) request()->query('per_page', 15);

        return PaginatedResponse::make($this->repository->paginate($q, $estadoUuid, $perPage));
    }

    public function show(string $uuid): JsonResponse
    {
        return DataResponse::make($this->repository->findByUuidOrFail($uuid));
    }

    public function ativos(): JsonResponse
    {
        return DataResponse::make($this->repository->ativos());
    }

    public function porEstado(string $estadoUuid): JsonResponse
    {
        return DataResponse::make($this->repository->getByEstado($estadoUuid));
    }
}
