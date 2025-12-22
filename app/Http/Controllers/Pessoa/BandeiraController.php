<?php
namespace App\Http\Controllers\Pessoa;

use App\Actions\Pessoa\Bandeira\CreateBandeiraAction;
use App\Actions\Pessoa\Bandeira\DeleteBandeiraAction;
use App\Actions\Pessoa\Bandeira\UpdateBandeiraAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pessoa\Bandeira\StoreBandeiraRequest;
use App\Http\Requests\Pessoa\Bandeira\UpdateBandeiraRequest;
use App\Repositories\Pessoa\Bandeira\BandeiraRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class BandeiraController extends Controller
{
  public function index(BandeiraRepository $repo): JsonResponse
  {
    $q = request()->query('q');
    $perPage = (int) request()->query('per_page', 15);

    return response()->json($repo->paginate($q, $perPage));
  }

  public function show(int $id, BandeiraRepository $repo): JsonResponse
  {
    return response()->json($repo->findOrFail($id));
  }

  public function store(StoreBandeiraRequest $request, CreateBandeiraAction $action): JsonResponse
  {
    try {
      $bandeira = $action->execute($request->validated());
      return response()->json($bandeira, Response::HTTP_CREATED);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function update(int $id, UpdateBandeiraRequest $request, UpdateBandeiraAction $action): JsonResponse
  {
    try {
      $bandeira = $action->execute($id, $request->validated());
      return response()->json($bandeira);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function destroy(int $id, DeleteBandeiraAction $action): JsonResponse
  {
    $action->execute($id);
    return response()->json(null, Response::HTTP_NO_CONTENT);
  }
}
