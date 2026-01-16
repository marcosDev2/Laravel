<?php

namespace App\Http\Controllers\Logs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Logs\IndexSystemLogRequest;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Logs\SystemLogRepository;
use Illuminate\Http\JsonResponse;

class SystemLogController extends Controller
{
    public function __construct(
        private readonly SystemLogRepository $repository
    ) {
    }

    public function index(IndexSystemLogRequest $request): JsonResponse
    {
        $filters = [
            'model' => $request->validated('model'),
            'table_name' => $request->validated('table_name'),
            'row_uuid' => $request->validated('row_uuid'),
            'operation' => $request->validated('operation'),
            'user_id' => $request->validated('user_id'),
            'user_name' => $request->validated('user_name'),
            'date_from' => $request->validated('date_from'),
            'date_to' => $request->validated('date_to'),
        ];

        $perPage = (int) ($request->validated('per_page') ?? 15);

        return PaginatedResponse::make($this->repository->paginate($filters, $perPage));
    }

    public function show(int $id): JsonResponse
    {
        return response()->json($this->repository->findByIdOrFail($id));
    }

    public function byRowUuid(string $uuid): JsonResponse
    {
        $perPage = (int) (request()->query('per_page') ?? 15);

        return PaginatedResponse::make($this->repository->getByRowUuid($uuid, $perPage));
    }
}
