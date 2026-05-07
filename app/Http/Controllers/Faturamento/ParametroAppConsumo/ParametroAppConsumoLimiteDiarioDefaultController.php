<?php

namespace App\Http\Controllers\Faturamento\ParametroAppConsumo;

use App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Default\CreateParametroAppConsumoLimiteDiarioDefaultAction;
use App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Default\DeleteParametroAppConsumoLimiteDiarioDefaultAction;
use App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Default\ListParametroAppConsumoLimiteDiarioDefaultAction;
use App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Default\ShowParametroAppConsumoLimiteDiarioDefaultAction;
use App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Default\UpdateParametroAppConsumoLimiteDiarioDefaultAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Faturamento\ParametroAppConsumo\LimiteDiario\Default\StoreParametroAppConsumoLimiteDiarioDefaultRequest;
use App\Http\Requests\Faturamento\ParametroAppConsumo\LimiteDiario\Default\UpdateParametroAppConsumoLimiteDiarioDefaultRequest;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\Request;

class ParametroAppConsumoLimiteDiarioDefaultController extends Controller
{
    public function __construct(
        private readonly ListParametroAppConsumoLimiteDiarioDefaultAction $listAction,
        private readonly ShowParametroAppConsumoLimiteDiarioDefaultAction $showAction,
        private readonly CreateParametroAppConsumoLimiteDiarioDefaultAction $createAction,
        private readonly UpdateParametroAppConsumoLimiteDiarioDefaultAction $updateAction,
        private readonly DeleteParametroAppConsumoLimiteDiarioDefaultAction $deleteAction,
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

    public function store(StoreParametroAppConsumoLimiteDiarioDefaultRequest $request)
    {
        return response()->json($this->createAction->execute($request->validated()), 201);
    }

    public function update(UpdateParametroAppConsumoLimiteDiarioDefaultRequest $request, string $uuid)
    {
        return response()->json($this->updateAction->execute($uuid, $request->validated()));
    }

    public function destroy(string $uuid)
    {
        $this->deleteAction->execute($uuid);

        return response()->json(null, 204);
    }
}
