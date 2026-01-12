<?php
namespace App\Http\Controllers\Pessoa;

use App\Actions\Pessoa\Rede\CreateRedeAction;
use App\Actions\Pessoa\Rede\DeleteRedeAction;
use App\Actions\Pessoa\Rede\UpdateRedeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pessoa\Rede\StoreRedeRequest;
use App\Http\Requests\Pessoa\Rede\UpdateRedeRequest;
use App\Models\Pessoa\Rede;
use App\Models\Pessoa\RedePosto;
use App\Repositories\Pessoa\Rede\RedeRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class RedeController extends Controller
{
  public function index(RedeRepository $repo): JsonResponse
  {
    $q = request()->query('q');
    $perPage = (int) request()->query('per_page', 15);

    return response()->json($repo->paginate($q, $perPage));
  }

  public function show(string $uuid, RedeRepository $repo): JsonResponse
  {
    return response()->json($repo->findByUuidOrFail($uuid));
  }

  public function store(StoreRedeRequest $request, CreateRedeAction $action): JsonResponse
  {
    try {
      $rede = $action->execute($request->validated());
      return response()->json($rede, Response::HTTP_CREATED);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function update(string $uuid, UpdateRedeRequest $request, UpdateRedeAction $action): JsonResponse
  {
    try {
      $rede = $action->execute($uuid, $request->validated());
      return response()->json($rede);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function destroy(Rede $rede): JsonResponse
  {
    $rede->delete();
    return response()->json(null, Response::HTTP_NO_CONTENT);
  }
}
