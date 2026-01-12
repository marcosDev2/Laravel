<?php

namespace App\Http\Controllers\Pessoa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pessoa\QualificacaoSocio\StoreQualificacaoSocioRequest;
use App\Http\Requests\Pessoa\QualificacaoSocio\UpdateQualificacaoSocioRequest;
use App\Models\Pessoa\QualificacaoSocio;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class QualificacaoSocioController extends Controller
{
    public function index(): JsonResponse
    {
        $q = request()->query('q');
        $perPage = (int) request()->query('per_page', 15);

        $query = QualificacaoSocio::query();
        if ($q) {
            $query->where('nome', 'ILIKE', "%{$q}%");
        }

        $paginator = $query->paginate($perPage);
        return response()->json($paginator);
    }

    public function show(string $uuid): JsonResponse
    {
        $item = QualificacaoSocio::where('uuid', $uuid)->firstOrFail();
        return response()->json($item);
    }

    public function store(StoreQualificacaoSocioRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['uuid'] = (string) Str::uuid();

        $item = QualificacaoSocio::create($data);
        return response()->json($item, Response::HTTP_CREATED);
    }

    public function update(string $uuid, UpdateQualificacaoSocioRequest $request): JsonResponse
    {
        $item = QualificacaoSocio::where('uuid', $uuid)->firstOrFail();
        $item->update($request->validated());
        return response()->json($item);
    }

    public function destroy(string $uuid): JsonResponse
    {
        $item = QualificacaoSocio::where('uuid', $uuid)->firstOrFail();
        $item->delete();
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
