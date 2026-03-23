<?php

namespace App\Http\Controllers\Autorizacao;

use App\Http\Controllers\Controller;
use App\Repositories\Autorizacao\PermissaoRepository;
use Illuminate\Http\JsonResponse;

class PermissaoController extends Controller
{
    public function __construct(
        private readonly PermissaoRepository $repository,
    ) {}

    public function index(): JsonResponse
    {
        $filters = request()->only(['base', 'metodo', 'campo']);

        return response()->json($this->repository->tree($filters));
    }
}
