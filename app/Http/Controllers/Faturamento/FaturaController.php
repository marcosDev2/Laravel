<?php

namespace App\Http\Controllers\Faturamento;

use App\Actions\Faturamento\Fatura\GenerateFaturaAction;
use App\Actions\Faturamento\Fatura\DebugFaturaChecklistAction;
use App\Actions\Faturamento\Fatura\ListFaturaAction;
use App\Actions\Faturamento\Fatura\SendFaturaEmailAction;
use App\Actions\Faturamento\Fatura\ShowFaturaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Faturamento\Fatura\DebugFaturaChecklistRequest;
use App\Http\Requests\Faturamento\Fatura\GenerateFaturaRequest;
use App\Http\Requests\Faturamento\Fatura\ListFaturaRequest;
use App\Http\Requests\Faturamento\Fatura\SendFaturaEmailRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;

class FaturaController extends Controller
{
    public function __construct(
        private readonly ListFaturaAction $listAction,
        private readonly ShowFaturaAction $showAction,
        private readonly GenerateFaturaAction $generateAction,
        private readonly DebugFaturaChecklistAction $debugChecklistAction,
        private readonly SendFaturaEmailAction $sendEmailAction,
    ) {
    }

    public function index(ListFaturaRequest $request)
    {
        return PaginatedResponse::make($this->listAction->execute($request->validated()));
    }

    public function show(string $uuid)
    {
        return DataResponse::make($this->showAction->execute($uuid));
    }

    public function gerar(GenerateFaturaRequest $request)
    {
        return DataResponse::make($this->generateAction->execute($request->validated()));
    }

    public function debugChecklist(DebugFaturaChecklistRequest $request)
    {
        return DataResponse::make($this->debugChecklistAction->execute($request->validated()));
    }

    public function enviarEmail(SendFaturaEmailRequest $request, string $uuid)
    {
        return DataResponse::make($this->sendEmailAction->execute($uuid, $request->validated()));
    }
}
