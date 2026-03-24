<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Crm\BancoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BancoController extends Controller
{
    public function __construct(
        private readonly BancoRepository $repository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $q = $request->query('q');
        $perPage = (int) $request->query('per_page', 15);

        return PaginatedResponse::make($this->repository->paginate($q, $perPage));
    }

    public function show(string $uuid): JsonResponse
    {
        return DataResponse::make($this->repository->findByUuidOrFail($uuid));
    }
}
