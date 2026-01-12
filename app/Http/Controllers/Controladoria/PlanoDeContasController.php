<?php

namespace App\Http\Controllers\Controladoria;

use App\Actions\Controladoria\PlanoDeContas\CreatePlanoDeContasAction;
use App\Http\Requests\Controladoria\PlanoDeContas\StorePlanoDeContasRequest;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PlanoDeContasController  
{
    public function store(StorePlanoDeContasRequest $request, CreatePlanoDeContasAction $action): JsonResponse
    {
        try {
            $bandeira = $action->execute($request->validated());
            return response()->json($bandeira, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

}
