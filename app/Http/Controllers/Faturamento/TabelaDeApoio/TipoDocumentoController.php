<?php

namespace App\Http\Controllers\Faturamento\TabelaDeApoio;

use App\Actions\Faturamento\TabelaDeApoio\TipoDocumento\CreateTipoDocumentoAction;
use App\Actions\Faturamento\TabelaDeApoio\TipoDocumento\DeleteTipoDocumentoAction;
use App\Actions\Faturamento\TabelaDeApoio\TipoDocumento\ListTipoDocumentoAction;
use App\Actions\Faturamento\TabelaDeApoio\TipoDocumento\ShowTipoDocumentoAction;
use App\Actions\Faturamento\TabelaDeApoio\TipoDocumento\UpdateTipoDocumentoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Faturamento\TabelaDeApoio\TipoDocumento\StoreTipoDocumentoRequest;
use App\Http\Requests\Faturamento\TabelaDeApoio\TipoDocumento\UpdateTipoDocumentoRequest;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\Request;

class TipoDocumentoController extends Controller
{
    public function __construct(
        private readonly ListTipoDocumentoAction $listAction,
        private readonly ShowTipoDocumentoAction $showAction,
        private readonly CreateTipoDocumentoAction $createAction,
        private readonly UpdateTipoDocumentoAction $updateAction,
        private readonly DeleteTipoDocumentoAction $deleteAction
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

    // public function store(StoreTipoDocumentoRequest $request)
    // {
    //     $payload = $this->createAction->execute($request->validated());

    //     return response()->json($payload, 201);
    // }

    // public function update(UpdateTipoDocumentoRequest $request, string $uuid)
    // {
    //     $payload = $this->updateAction->execute($uuid, $request->validated());

    //     return response()->json($payload);
    // }

    // public function destroy(string $uuid)
    // {
    //     $this->deleteAction->execute($uuid);

    //     return response()->json(null, 204);
    // }
}
