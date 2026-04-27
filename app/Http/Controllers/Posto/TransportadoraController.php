<?php

namespace App\Http\Controllers\Posto;

use App\Actions\Posto\ListTransportadorasAction;
use App\Actions\Posto\ShowTransportadoraAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Posto\ListTransportadorasRequest;
use App\Http\Requests\Posto\ShowTransportadoraRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\JsonResponse;

class TransportadoraController extends Controller
{
    public function __construct(
        private readonly ListTransportadorasAction $listAction,
        private readonly ShowTransportadoraAction $showAction,
    ) {}

    public function index(ListTransportadorasRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $perPage = (int) ($validated['per_page'] ?? 15);

        return PaginatedResponse::make($this->listAction->execute($validated, $perPage));
    }

    public function show(ShowTransportadoraRequest $request, string $cpfCnpj): JsonResponse
    {
        return DataResponse::make($this->showAction->execute($cpfCnpj, $request->validated()));
    }
}
