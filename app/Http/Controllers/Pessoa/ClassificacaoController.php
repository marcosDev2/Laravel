<?php
namespace App\Http\Controllers\Pessoa;

use App\Actions\Pessoa\Classificacao\CreateClassificacaoAction;
use App\Actions\Pessoa\Classificacao\UpdateClassificacaoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pessoa\Classificacao\StoreClassificacaoRequest;
use App\Http\Requests\Pessoa\Classificacao\UpdateClassificacaoRequest;
use App\Http\Responses\PaginatedResponse;
use App\Models\Pessoa\ClassificacaoPosto;
use App\Repositories\Pessoa\Classificacao\ClassificacaoRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ClassificacaoController extends Controller
{
  public function index(ClassificacaoRepository $repo): JsonResponse
  {
    $q = request()->query('q');
    $perPage = (int) request()->query('per_page', 15);

    $paginator = $repo->paginate($q, $perPage);
    return PaginatedResponse::make($paginator);
  }

  public function show(string $uuid, ClassificacaoRepository $repo): JsonResponse
  {
    return response()->json($repo->findByUuidOrFail($uuid));
  }

  public function store(StoreClassificacaoRequest $request, CreateClassificacaoAction $action): JsonResponse
  {
    try {
      $item = $action->execute($request->validated());
      return response()->json($item, Response::HTTP_CREATED);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function update(string $uuid, UpdateClassificacaoRequest $request, UpdateClassificacaoAction $action): JsonResponse
  {
    try {
      $item = $action->execute($uuid, $request->validated());
      return response()->json($item);
    } catch (DomainException $e) {
      return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
  }

  public function destroy(ClassificacaoPosto $classificacao): JsonResponse
  {
    $classificacao->delete();
    return response()->json(null, Response::HTTP_NO_CONTENT);
  }
}
