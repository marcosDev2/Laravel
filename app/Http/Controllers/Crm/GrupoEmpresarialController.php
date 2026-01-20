<?php
namespace App\Http\Controllers\Crm;

use App\Actions\Crm\GrupoEmpresarial\CreateGrupoEmpresarialAction;
use App\Actions\Crm\GrupoEmpresarial\UpdateGrupoEmpresarialAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\GrupoEmpresarial\StoreGrupoEmpresarialRequest;
use App\Http\Requests\Crm\GrupoEmpresarial\UpdateGrupoEmpresarialRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Crm\GrupoEmpresarial\GrupoEmpresarialRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class GrupoEmpresarialController extends Controller
{
  public function __construct(
    private readonly GrupoEmpresarialRepository $repository,
    private readonly CreateGrupoEmpresarialAction $createAction,
    private readonly UpdateGrupoEmpresarialAction $updateAction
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

  public function store(StoreGrupoEmpresarialRequest $request): JsonResponse
  {
    try {
      $item = $this->createAction->execute($request->validated());
      return response()->json($item, Response::HTTP_CREATED);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function update(string $uuid, UpdateGrupoEmpresarialRequest $request): JsonResponse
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
