<?php

namespace App\Http\Controllers\Autorizacao;

use App\Http\Controllers\Controller;
use App\Repositories\Autorizacao\PermissaoRepository;
use App\Repositories\Autorizacao\PermissaoDesignRepository;
use Illuminate\Http\JsonResponse;

class PermissaoController extends Controller
{
    public function __construct(
        private readonly PermissaoRepository $repository,
        private readonly PermissaoDesignRepository $designRepository,
    ) {
    }

    public function index(): JsonResponse
    {
        $perPage = (int) request()->query('per_page', 100);
        $designPerPage = (int) request()->query('design_per_page', $perPage);

        $filters = request()->only(['base', 'metodo', 'campo']);
        $designFilters = request()->only(['slug', 'modulo']);

        $permissoes = $this->repository->paginate($perPage, $filters);
        $permissoesDesign = $this->designRepository->paginate($designPerPage, $designFilters);

        return response()->json([
            'data' => $permissoes->items(),
            'meta' => [
                'current_page' => $permissoes->currentPage(),
                'from' => $permissoes->firstItem(),
                'last_page' => $permissoes->lastPage(),
                'per_page' => $permissoes->perPage(),
                'to' => $permissoes->lastItem(),
                'total' => $permissoes->total(),
            ],
            'links' => [
                'first' => $permissoes->url(1),
                'last' => $permissoes->url($permissoes->lastPage()),
                'prev' => $permissoes->previousPageUrl(),
                'next' => $permissoes->nextPageUrl(),
            ],
            'permissoes_design' => [
                'data' => $permissoesDesign->items(),
                'meta' => [
                    'current_page' => $permissoesDesign->currentPage(),
                    'from' => $permissoesDesign->firstItem(),
                    'last_page' => $permissoesDesign->lastPage(),
                    'per_page' => $permissoesDesign->perPage(),
                    'to' => $permissoesDesign->lastItem(),
                    'total' => $permissoesDesign->total(),
                ],
                'links' => [
                    'first' => $permissoesDesign->url(1),
                    'last' => $permissoesDesign->url($permissoesDesign->lastPage()),
                    'prev' => $permissoesDesign->previousPageUrl(),
                    'next' => $permissoesDesign->nextPageUrl(),
                ],
            ],
        ]);
    }
}
