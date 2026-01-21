<?php
namespace App\Http\Controllers\Crm;

use App\Actions\Crm\Rede\CreateRedeAction;
use App\Actions\Crm\Rede\UpdateRedeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\Rede\StoreRedeRequest;
use App\Http\Requests\Crm\Rede\UpdateRedeRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Crm\Rede\RedeRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class RedeController extends Controller
{
  public function __construct(
    private readonly RedeRepository $repository,
    private readonly CreateRedeAction $createAction,
    private readonly UpdateRedeAction $updateAction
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

  public function store(StoreRedeRequest $request): JsonResponse
  {
    try {
      $rede = $this->createAction->execute($request->validated());
      return response()->json($rede, Response::HTTP_CREATED);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function update(string $uuid, UpdateRedeRequest $request): JsonResponse
  {
    try {
      $rede = $this->updateAction->execute($uuid, $request->validated());
      return response()->json($rede);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function destroy(string $uuid): JsonResponse
  {
    $rede = $this->repository->findByUuidOrFail($uuid);
    $rede->delete();
    return response()->json(null, Response::HTTP_NO_CONTENT);
  }
}
