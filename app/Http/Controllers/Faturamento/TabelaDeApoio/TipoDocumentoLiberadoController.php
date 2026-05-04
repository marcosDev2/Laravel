<?php

namespace App\Http\Controllers\Faturamento\TabelaDeApoio;

use App\Actions\Faturamento\TabelaDeApoio\TipoDocumentoLiberado\CreateTipoDocumentoLiberadoAction;
use App\Actions\Faturamento\TabelaDeApoio\TipoDocumentoLiberado\DeleteTipoDocumentoLiberadoAction;
use App\Actions\Faturamento\TabelaDeApoio\TipoDocumentoLiberado\ListTipoDocumentoLiberadoAction;
use App\Actions\Faturamento\TabelaDeApoio\TipoDocumentoLiberado\ShowTipoDocumentoLiberadoAction;
use App\Actions\Faturamento\TabelaDeApoio\TipoDocumentoLiberado\UpdateTipoDocumentoLiberadoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Faturamento\TabelaDeApoio\TipoDocumentoLiberado\StoreTipoDocumentoLiberadoRequest;
use App\Http\Requests\Faturamento\TabelaDeApoio\TipoDocumentoLiberado\UpdateTipoDocumentoLiberadoRequest;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\Request;

class TipoDocumentoLiberadoController extends Controller
{
    public function __construct(
        private readonly ListTipoDocumentoLiberadoAction $listAction,
        private readonly ShowTipoDocumentoLiberadoAction $showAction,
        private readonly CreateTipoDocumentoLiberadoAction $createAction,
        private readonly UpdateTipoDocumentoLiberadoAction $updateAction,
        private readonly DeleteTipoDocumentoLiberadoAction $deleteAction,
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

    public function store(StoreTipoDocumentoLiberadoRequest $request)
    {
        $payload = $this->createAction->execute($request->validated());

        return response()->json($payload, 201);
    }

    public function update(UpdateTipoDocumentoLiberadoRequest $request, string $uuid)
    {
        $payload = $this->updateAction->execute($uuid, $request->validated());

        return response()->json($payload);
    }

    public function destroy(string $uuid)
    {
        $this->deleteAction->execute($uuid);

        return response()->json(null, 204);
    }
}
