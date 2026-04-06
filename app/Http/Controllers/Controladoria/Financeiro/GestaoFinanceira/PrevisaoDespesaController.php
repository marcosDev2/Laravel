<?php

namespace App\Http\Controllers\Controladoria\Financeiro\GestaoFinanceira;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\CreatePrevisaoDespesaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\DeletePrevisaoDespesaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\EfetivarPrevisaoDespesaCompetenciaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\ListPrevisaoDespesaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\ShowPrevisaoDespesaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\UpdatePrevisaoDespesaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\EfetivarPrevisaoDespesaCompetenciaRequest;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\StorePrevisaoDespesaRequest;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\UpdatePrevisaoDespesaRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PrevisaoDespesaController extends Controller
{
    public function __construct(
        private readonly ListPrevisaoDespesaAction $listAction,
        private readonly ShowPrevisaoDespesaAction $showAction,
        private readonly CreatePrevisaoDespesaAction $createAction,
        private readonly UpdatePrevisaoDespesaAction $updateAction,
        private readonly DeletePrevisaoDespesaAction $deleteAction,
        private readonly EfetivarPrevisaoDespesaCompetenciaAction $efetivarAction,
    ) {
    }

    public function index(Request $request)
    {
        $paginator = $this->listAction->execute($request->all());

        return PaginatedResponse::make($paginator);
    }

    public function show(string $uuid)
    {
        return response()->json($this->showAction->execute($uuid));
    }

    public function store(StorePrevisaoDespesaRequest $request)
    {
        try {
            $previsao = $this->createAction->execute($request->validated());

            return response()->json($this->showAction->execute($previsao->uuid), Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(UpdatePrevisaoDespesaRequest $request, string $uuid)
    {
        try {
            $previsao = $this->updateAction->execute($uuid, $request->validated());

            return response()->json($this->showAction->execute($previsao->uuid));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid)
    {
        try {
            $this->deleteAction->execute($uuid);

            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function efetivarCompetencia(
        EfetivarPrevisaoDespesaCompetenciaRequest $request,
        string $competencia_uuid
    ) {
        try {
            return response()->json(
                $this->efetivarAction->execute($competencia_uuid, $request->validated()),
                Response::HTTP_CREATED
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
