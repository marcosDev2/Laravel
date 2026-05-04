<?php

namespace App\Http\Controllers\Lancamento;

use App\Actions\Lancamento\Integracoes\Tokens\CreateIntegracaoTokenAction;
use App\Actions\Lancamento\Integracoes\Tokens\DeleteIntegracaoTokenAction;
use App\Actions\Lancamento\Integracoes\Tokens\ListIntegracaoTokenAction;
use App\Actions\Lancamento\Integracoes\Tokens\ShowIntegracaoTokenAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lancamento\IntegracaoToken\StoreIntegracaoTokenRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Models\User;
use Illuminate\Http\Request;

class IntegracaoTokenController extends Controller
{
    public function __construct(
        private readonly ListIntegracaoTokenAction $listAction,
        private readonly ShowIntegracaoTokenAction $showAction,
        private readonly CreateIntegracaoTokenAction $createAction,
        private readonly DeleteIntegracaoTokenAction $deleteAction,
    ) {
    }

    public function index(Request $request)
    {
        return PaginatedResponse::make($this->listAction->execute($request->all()));
    }

    public function store(StoreIntegracaoTokenRequest $request)
    {
        /** @var User|null $user */
        $user = $request->user();

        return DataResponse::make(
            $this->createAction->execute($request->validated(), $user?->uuid),
            201
        );
    }

    public function show(string $uuid)
    {
        return DataResponse::make($this->showAction->execute($uuid));
    }

    public function destroy(Request $request, string $uuid)
    {
        /** @var User|null $user */
        $user = $request->user();

        $this->deleteAction->execute($uuid, $user?->uuid);

        return response()->json(null, 204);
    }
}
