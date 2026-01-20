<?php
namespace App\Http\Controllers\Crm;

use App\Actions\Crm\Classificacao\CreateClassificacaoAction;
use App\Actions\Crm\Classificacao\UpdateClassificacaoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\Classificacao\StoreClassificacaoRequest;
use App\Http\Requests\Crm\Classificacao\UpdateClassificacaoRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Crm\Classificacao\ClassificacaoRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ClassificacaoController extends Controller
{
  public function __construct(
    private readonly ClassificacaoRepository $repository,
    private readonly CreateClassificacaoAction $createAction,
    private readonly UpdateClassificacaoAction $updateAction
  ) {}

  public function index(): JsonResponse
  {
    $q = request()->query('q');
    $perPage = (int) request()->query('per_page', 15);

    return PaginatedResponse::make($this->repository->paginate($q, $perPage));
  }

  public function ativos(): JsonResponse
  {
    return response()->json($this->repository->ativos());
  }

  public function show(string $uuid): JsonResponse
  {
    return DataResponse::make($this->repository->findByUuidOrFail($uuid));
  }

  public function store(StoreClassificacaoRequest $request): JsonResponse
  {
    try {
      $item = $this->createAction->execute($request->validated());
      return response()->json($item, Response::HTTP_CREATED);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function update(string $uuid, UpdateClassificacaoRequest $request): JsonResponse
  {
    try {
      $item = $this->updateAction->execute($uuid, $request->validated());
      return response()->json($item);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function destroy(string $uuid): JsonResponse
  {
    $item = $this->repository->findByUuidOrFail($uuid);
    $item->delete();
    return response()->json(null, Response::HTTP_NO_CONTENT);
  }
}
