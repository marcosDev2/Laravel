<?php

namespace App\Http\Controllers\Shared;

use App\Actions\Shared\CampoPadrao\CreateCampoPadraoAction;
use App\Actions\Shared\CampoPadrao\DeleteCampoPadraoAction;
use App\Actions\Shared\CampoPadrao\ListCampoPadraoAction;
use App\Actions\Shared\CampoPadrao\ShowCampoPadraoAction;
use App\Actions\Shared\CampoPadrao\UpdateCampoPadraoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shared\CampoPadrao\StoreCampoPadraoRequest;
use App\Http\Requests\Shared\CampoPadrao\UpdateCampoPadraoRequest;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Shared\CampoPadraoRepository;
use DomainException;
use Illuminate\Support\Arr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CampoPadraoController extends Controller
{
    private const UPDATE_FIELDS = [
        'dados_json_controladoria',
        'dados_json_crm',
    ];

    public function index(Request $request, ListCampoPadraoAction $action): JsonResponse
    {
        try {
            $perPage = (int) $request->query('per_page', 15);
            return PaginatedResponse::make($action->execute($perPage));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function store(StoreCampoPadraoRequest $request, CreateCampoPadraoAction $action, ShowCampoPadraoAction $show): JsonResponse
    {
        try {
            $created = $action->execute($request->validated());
            return response()->json($show->execute($created->uuid), Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function show(string $campo_padrao, ShowCampoPadraoAction $action): JsonResponse
    {
        try {
            return response()->json($action->execute($campo_padrao));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }

    public function update(UpdateCampoPadraoRequest $request, string $campo_padrao, UpdateCampoPadraoAction $action, ShowCampoPadraoAction $show): JsonResponse
    {
        try {
            $updated = $action->execute($campo_padrao, $this->resolveUpdatePayload($request));
            return response()->json($show->execute($updated->uuid));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function updateSingleton(UpdateCampoPadraoRequest $request, CampoPadraoRepository $repo, UpdateCampoPadraoAction $action, ShowCampoPadraoAction $show): JsonResponse
    {
        try {
            $model = $repo->first();

            if (!$model) {
                throw new DomainException('Campo padrão não encontrado.');
            }

            $updated = $action->execute($model->uuid, $this->resolveUpdatePayload($request));

            return response()->json($show->execute($updated->uuid));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $campo_padrao, DeleteCampoPadraoAction $action): JsonResponse
    {
        try {
            $action->execute($campo_padrao);
            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }

    private function resolveUpdatePayload(UpdateCampoPadraoRequest $request): array
    {
        $validated = $request->validated();

        return Arr::only($validated, self::UPDATE_FIELDS);
    }
}
