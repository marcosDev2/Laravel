<?php

namespace App\Http\Controllers\Controladoria;

use App\Actions\Controladoria\PlanoDeContas\CreatePlanoDeContasAction;
use App\Actions\Controladoria\PlanoDeContas\DeletePlanoDeContasAction;
use App\Actions\Controladoria\PlanoDeContas\ListPlanoDeContasByUiid;
use App\Actions\Controladoria\PlanoDeContas\ListPlanoDeContasTreeAction;
use App\Actions\Controladoria\PlanoDeContas\UpdatePlanoDeContasAction;
use App\Http\Requests\Controladoria\PlanoDeContas\StorePlanoDeContasRequest;
use App\Http\Requests\Controladoria\PlanoDeContas\UpdatePlanoDeContasRequest;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Controladoria\PlanoDeContas;

class PlanoDeContasController
{

    public function __construct(
        private PlanoDeContaRepository $repo
    ) {
    }

    public function store(StorePlanoDeContasRequest $request, CreatePlanoDeContasAction $action): JsonResponse
    {
        try {
            $bandeira = $action->execute($request->validated());
            return response()->json($bandeira, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function index(Request $request, ListPlanoDeContasTreeAction $action)
    {
        $uuidPessoas = $request->query('uuid_pessoas', $request->query('uuid_pessoa'));

        return response()->json(
            $action->execute(
                $request->query('q'),
                (int) $request->query('per_page', 15),
                $uuidPessoas
            )
        );
    }

    public function show(ListPlanoDeContasByUiid $action, string $uuid): JsonResponse
    {
        return response()->json($action->execute($uuid));
    }

    public function update(UpdatePlanoDeContasRequest $request, UpdatePlanoDeContasAction $action, string $uuid)
    {
       $action->execute($uuid, $request->validated());

        return response()->json(null);

    }

    public function destroy(string $uuid, DeletePlanoDeContasAction $deleteAction): JsonResponse
    {
        $plano = PlanoDeContas::where('uuid', $uuid)->firstOrFail();
        $deleteAction->execute($plano->uuid);
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
