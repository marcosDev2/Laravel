<?php

namespace App\Http\Controllers\Autorizacao;

use App\Http\Controllers\Controller;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Autorizacao\PermissaoRepository;
use Illuminate\Http\JsonResponse;

class PermissaoController extends Controller
{
    public function __construct(
        private readonly PermissaoRepository $repository,
    ) {
    }

    public function index(): JsonResponse
    {
        $perPage = (int) request()->query('per_page', 100);
        $filters = request()->only(['base', 'metodo']);
        return PaginatedResponse::make($this->repository->paginate($perPage, $filters));
    }
}
