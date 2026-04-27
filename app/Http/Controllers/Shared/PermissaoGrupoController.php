<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Repositories\Autorizacao\PermissaoGrupoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermissaoGrupoController extends Controller
{
    public function __construct(
        private readonly PermissaoGrupoRepository $repository,
    ) {}

    public function select(Request $request): JsonResponse
    {
        return response()->json($this->repository->listOptions($request->only(['contexto_tipo_pessoa'])));
    }
}
