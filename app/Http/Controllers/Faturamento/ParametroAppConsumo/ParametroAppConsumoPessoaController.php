<?php

namespace App\Http\Controllers\Faturamento\ParametroAppConsumo;

use App\Actions\Faturamento\ParametroAppConsumo\Pessoa\CreateParametroAppConsumoPessoaAction;
use App\Actions\Faturamento\ParametroAppConsumo\Pessoa\DeleteParametroAppConsumoPessoaAction;
use App\Actions\Faturamento\ParametroAppConsumo\Pessoa\ListParametroAppConsumoPessoaAction;
use App\Actions\Faturamento\ParametroAppConsumo\Pessoa\ShowParametroAppConsumoPessoaAction;
use App\Actions\Faturamento\ParametroAppConsumo\Pessoa\UpdateParametroAppConsumoPessoaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Faturamento\ParametroAppConsumo\Pessoa\StoreParametroAppConsumoPessoaRequest;
use App\Http\Requests\Faturamento\ParametroAppConsumo\Pessoa\UpdateParametroAppConsumoPessoaRequest;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\Request;

class ParametroAppConsumoPessoaController extends Controller
{
    public function __construct(
        private readonly ListParametroAppConsumoPessoaAction $listAction,
        private readonly ShowParametroAppConsumoPessoaAction $showAction,
        private readonly CreateParametroAppConsumoPessoaAction $createAction,
        private readonly UpdateParametroAppConsumoPessoaAction $updateAction,
        private readonly DeleteParametroAppConsumoPessoaAction $deleteAction,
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

    public function store(StoreParametroAppConsumoPessoaRequest $request)
    {
        return response()->json($this->createAction->execute($request->validated()), 201);
    }

    public function update(UpdateParametroAppConsumoPessoaRequest $request, string $uuid)
    {
        return response()->json($this->updateAction->execute($uuid, $request->validated()));
    }

    public function destroy(string $uuid)
    {
        $this->deleteAction->execute($uuid);

        return response()->json(null, 204);
    }
}
