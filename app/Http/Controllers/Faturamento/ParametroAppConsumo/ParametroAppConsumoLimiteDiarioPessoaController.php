<?php

namespace App\Http\Controllers\Faturamento\ParametroAppConsumo;

use App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa\CreateParametroAppConsumoLimiteDiarioPessoaAction;
use App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa\DeleteParametroAppConsumoLimiteDiarioPessoaAction;
use App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa\ListParametroAppConsumoLimiteDiarioPessoaAction;
use App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa\ShowParametroAppConsumoLimiteDiarioPessoaAction;
use App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa\UpdateParametroAppConsumoLimiteDiarioPessoaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa\StoreParametroAppConsumoLimiteDiarioPessoaRequest;
use App\Http\Requests\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa\UpdateParametroAppConsumoLimiteDiarioPessoaRequest;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\Request;

class ParametroAppConsumoLimiteDiarioPessoaController extends Controller
{
    public function __construct(
        private readonly ListParametroAppConsumoLimiteDiarioPessoaAction $listAction,
        private readonly ShowParametroAppConsumoLimiteDiarioPessoaAction $showAction,
        private readonly CreateParametroAppConsumoLimiteDiarioPessoaAction $createAction,
        private readonly UpdateParametroAppConsumoLimiteDiarioPessoaAction $updateAction,
        private readonly DeleteParametroAppConsumoLimiteDiarioPessoaAction $deleteAction,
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

    public function store(StoreParametroAppConsumoLimiteDiarioPessoaRequest $request)
    {
        return response()->json($this->createAction->execute($request->validated()), 201);
    }

    public function update(UpdateParametroAppConsumoLimiteDiarioPessoaRequest $request, string $uuid)
    {
        return response()->json($this->updateAction->execute($uuid, $request->validated()));
    }

    public function destroy(string $uuid)
    {
        $this->deleteAction->execute($uuid);

        return response()->json(null, 204);
    }
}
