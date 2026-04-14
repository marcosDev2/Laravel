<?php

namespace App\Http\Controllers\Shared;

use App\Actions\Shared\ProdutoServico\ListProdutoServicoAction;
use App\Actions\Shared\ProdutoServico\ShowProdutoServicoAction;
use App\Http\Controllers\Controller;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProdutoServicoController extends Controller
{
    public function index(Request $request, ListProdutoServicoAction $action): JsonResponse
    {
        return PaginatedResponse::make($action->execute($request->all()));
    }

    public function show(string $uuid, ShowProdutoServicoAction $action): JsonResponse
    {
        return DataResponse::make($action->execute($uuid));
    }
}
