<?php

namespace App\Http\Controllers\Faturamento\Conferencia;

use App\Actions\Faturamento\Conferencia\ApproveLancamentoAction;
use App\Actions\Faturamento\Conferencia\ListConferenciaAction;
use App\Actions\Faturamento\Conferencia\RejectLancamentoAction;
use App\Actions\Faturamento\Conferencia\ShowLancamentoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Faturamento\Conferencia\ApproveLancamentoRequest;
use App\Http\Requests\Faturamento\Conferencia\RejectLancamentoRequest;
use Illuminate\Http\Request;

class ConferenciaController extends Controller
{
    public function __construct(
        private readonly ListConferenciaAction $listAction,
        private readonly ShowLancamentoAction $showAction,
        private readonly ApproveLancamentoAction $approveAction,
        private readonly RejectLancamentoAction $rejectAction
    ) {
    }

    public function index(Request $request)
    {
        return response()->json($this->listAction->execute($request->all()));
    }

    public function show(string $uuid)
    {
        return response()->json($this->showAction->execute($uuid));
    }

    public function aprovar(ApproveLancamentoRequest $request, string $uuid)
    {
        return response()->json($this->approveAction->execute($uuid));
    }

    public function reprovar(RejectLancamentoRequest $request, string $uuid)
    {
        $motivo = $request->validated()['motivo_reprovacao_uuid'] ?? null;

        return response()->json($this->rejectAction->execute($uuid, $motivo));
    }

}
