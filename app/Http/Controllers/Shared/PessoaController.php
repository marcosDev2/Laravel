<?php

namespace App\Http\Controllers\Shared;

use App\Actions\Shared\Pessoa\ListPessoaAction;
use App\Actions\Shared\Pessoa\ShowPessoaAction;
use App\Http\Controllers\Controller;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PessoaController extends Controller
{
    public function index(Request $request, ListPessoaAction $action): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 15);

        $searchFilters = [];
        foreach (['nome', 'cpf_cnpj', 'ruc'] as $field) {
            $value = $request->query($field);

            if ($value) {
                $searchFilters[$field] = $value;
            }
        }

        $filters = [];
        foreach (['cliente', 'fornecedor', 'frota', 'motorista', 'transportadora', 'posto', 'prospect', 'socio', 'pf_pj', 'ativo'] as $filter) {
            $value = $request->query($filter);

            if ($value !== null) {
                $filters[$filter] = $value === 'true' ? true : ($value === 'false' ? false : $value);
            }
        }

        $tipo = $request->query('tipo');
        if ($tipo) {
            $filters[$tipo] = true;
        }

        return PaginatedResponse::make($action->execute($searchFilters, $filters, $perPage));
    }

    public function show(string $uuid, ShowPessoaAction $action): JsonResponse
    {
        return DataResponse::make($action->execute($uuid));
    }
}
