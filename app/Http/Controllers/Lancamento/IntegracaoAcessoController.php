<?php

namespace App\Http\Controllers\Lancamento;

use App\Actions\Lancamento\IntegracaoAcesso\CreateIntegracaoAcessoAction;
use App\Actions\Lancamento\IntegracaoAcesso\DeleteIntegracaoAcessoAction;
use App\Actions\Lancamento\IntegracaoAcesso\GenerateIntegracaoAcessoTokenAction;
use App\Actions\Lancamento\IntegracaoAcesso\ListIntegracaoAcessoAction;
use App\Actions\Lancamento\IntegracaoAcesso\ShowIntegracaoAcessoAction;
use App\Actions\Lancamento\IntegracaoAcesso\UpdateIntegracaoAcessoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lancamento\IntegracaoAcesso\StoreIntegracaoAcessoRequest;
use App\Http\Requests\Lancamento\IntegracaoAcesso\UpdateIntegracaoAcessoRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\Request;

class IntegracaoAcessoController extends Controller
{
    public function __construct(
        private readonly ListIntegracaoAcessoAction $listAction,
        private readonly ShowIntegracaoAcessoAction $showAction,
        private readonly CreateIntegracaoAcessoAction $createAction,
        private readonly UpdateIntegracaoAcessoAction $updateAction,
        private readonly DeleteIntegracaoAcessoAction $deleteAction,
        private readonly GenerateIntegracaoAcessoTokenAction $generateTokenAction,
    ) {
    }

    public function index(Request $request)
    {
        return PaginatedResponse::make($this->listAction->execute($request->all()));
    }

    public function show(string $uuid)
    {
        return DataResponse::make($this->showAction->execute($uuid));
    }

    public function store(StoreIntegracaoAcessoRequest $request)
    {
        return DataResponse::make($this->createAction->execute($request->validated()), 201);
    }

    public function update(UpdateIntegracaoAcessoRequest $request, string $uuid)
    {
        return DataResponse::make($this->updateAction->execute($uuid, $request->validated()));
    }

    public function destroy(string $uuid)
    {
        $this->deleteAction->execute($uuid);

        return response()->json(null, 204);
    }

    public function generateToken(string $uuid)
    {
        return DataResponse::make($this->generateTokenAction->execute($uuid), 201);
    }
}
