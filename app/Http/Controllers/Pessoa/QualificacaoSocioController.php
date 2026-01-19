<?php
namespace App\Http\Controllers\Pessoa;

use App\Actions\Pessoa\QualificacaoSocio\CreateQualificacaoSocioAction;
use App\Actions\Pessoa\QualificacaoSocio\UpdateQualificacaoSocioAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pessoa\QualificacaoSocio\StoreQualificacaoSocioRequest;
use App\Http\Requests\Pessoa\QualificacaoSocio\UpdateQualificacaoSocioRequest;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Pessoa\QualificacaoSocio\QualificacaoSocioRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class QualificacaoSocioController extends Controller
{
  public function __construct(
    private readonly QualificacaoSocioRepository $repository,
    private readonly CreateQualificacaoSocioAction $createAction,
    private readonly UpdateQualificacaoSocioAction $updateAction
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
    return response()->json($this->repository->findByUuidOrFail($uuid));
  }

  public function store(StoreQualificacaoSocioRequest $request): JsonResponse
  {
    try {
      $item = $this->createAction->execute($request->validated());
      return response()->json($item, Response::HTTP_CREATED);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function update(string $uuid, UpdateQualificacaoSocioRequest $request): JsonResponse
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
