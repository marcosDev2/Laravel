<?php
namespace App\Http\Controllers\Crm;

use App\Actions\Crm\Bandeira\CreateBandeiraAction;
use App\Actions\Crm\Bandeira\UpdateBandeiraAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\Bandeira\StoreBandeiraRequest;
use App\Http\Requests\Crm\Bandeira\UpdateBandeiraRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Crm\Bandeira\BandeiraRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class BandeiraController extends Controller
{
  public function __construct(
    private readonly BandeiraRepository $repository,
    private readonly CreateBandeiraAction $createAction,
    private readonly UpdateBandeiraAction $updateAction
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

  public function store(StoreBandeiraRequest $request): JsonResponse
  {
    try {
      $bandeira = $this->createAction->execute($request->validated());
      return response()->json($bandeira, Response::HTTP_CREATED);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function update(string $uuid, UpdateBandeiraRequest $request): JsonResponse
  {
    try {
      $bandeira = $this->updateAction->execute($uuid, $request->validated());
      return response()->json($bandeira);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function destroy(string $uuid): JsonResponse
  {
    $bandeira = $this->repository->findByUuidOrFail($uuid);
    $bandeira->delete();
    return response()->json(null, Response::HTTP_NO_CONTENT);
  }
}
