<?php

namespace App\Http\Controllers\Faturamento\ParametroAppConsumo;

use App\Actions\Faturamento\ParametroAppConsumo\Default\CreateParametroAppConsumoDefaultAction;
use App\Actions\Faturamento\ParametroAppConsumo\Default\DeleteParametroAppConsumoDefaultAction;
use App\Actions\Faturamento\ParametroAppConsumo\Default\ListParametroAppConsumoDefaultAction;
use App\Actions\Faturamento\ParametroAppConsumo\Default\ShowParametroAppConsumoDefaultAction;
use App\Actions\Faturamento\ParametroAppConsumo\Default\UpdateParametroAppConsumoDefaultAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Faturamento\ParametroAppConsumo\Default\StoreParametroAppConsumoDefaultRequest;
use App\Http\Requests\Faturamento\ParametroAppConsumo\Default\UpdateParametroAppConsumoDefaultRequest;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\Request;

class ParametroAppConsumoDefaultController extends Controller
{
    public function __construct(
        private readonly ListParametroAppConsumoDefaultAction $listAction,
        private readonly ShowParametroAppConsumoDefaultAction $showAction,
        private readonly CreateParametroAppConsumoDefaultAction $createAction,
        private readonly UpdateParametroAppConsumoDefaultAction $updateAction,
        private readonly DeleteParametroAppConsumoDefaultAction $deleteAction,
    ) {
    }

    public function index(Request $request)
    {
        return PaginatedResponse::make($this->listAction->execute($request->all()));
    }

    public function show(string $uuid)
    {
        return response()->json($this->showAction->execute($uuid));
    }

    public function store(StoreParametroAppConsumoDefaultRequest $request)
    {
        return response()->json($this->createAction->execute($request->validated()), 201);
    }

    public function update(UpdateParametroAppConsumoDefaultRequest $request, string $uuid)
    {
        return response()->json($this->updateAction->execute($uuid, $request->validated()));
    }

    public function destroy(string $uuid)
    {
        $this->deleteAction->execute($uuid);

        return response()->json(null, 204);
    }
}
