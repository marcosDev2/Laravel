<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Http\Responses\DataResponse;
use App\Repositories\Autorizacao\GrupoEmpresarialGrupoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GrupoEmpresarialGrupoController extends Controller
{
    public function __construct(
        private readonly GrupoEmpresarialGrupoRepository $repository,
    ) {}

    public function select(Request $request): JsonResponse
    {
        return response()->json($this->repository->listOptions($request->user()));
    }

    public function showEmpresas(string $id, Request $request): JsonResponse
    {
        return DataResponse::make($this->repository->findByIdWithEmpresasForUser($id, $request->user()));
    }
}
