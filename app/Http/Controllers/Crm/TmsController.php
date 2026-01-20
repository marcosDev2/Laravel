<?php
namespace App\Http\Controllers\Crm;

use App\Actions\Crm\Tms\CreateTmsAction;
use App\Actions\Crm\Tms\UpdateTmsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\Tms\StoreTmsRequest;
use App\Http\Requests\Crm\Tms\UpdateTmsRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Crm\Tms\TmsRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class TmsController extends Controller
{
  public function __construct(
    private readonly TmsRepository $repository,
    private readonly CreateTmsAction $createAction,
    private readonly UpdateTmsAction $updateAction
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

  public function store(StoreTmsRequest $request): JsonResponse
  {
    try {
      $item = $this->createAction->execute($request->validated());
      return response()->json($item, Response::HTTP_CREATED);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function update(string $uuid, UpdateTmsRequest $request): JsonResponse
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
