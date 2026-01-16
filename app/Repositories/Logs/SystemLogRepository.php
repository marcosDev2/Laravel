<?php

namespace App\Repositories\Logs;

use App\Models\Logs\SystemLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SystemLogRepository
{
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $dateFrom = $filters['date_from'] ?? now()->toDateString();
        $dateTo = $filters['date_to'] ?? now()->toDateString();

        return SystemLog::query()
            ->when($filters['model'] ?? null, fn($q, $model) => $q->where('model', 'ilike', "%{$model}%"))
            ->when($filters['table_name'] ?? null, fn($q, $table) => $q->where('table_name', $table))
            ->when($filters['row_uuid'] ?? null, fn($q, $uuid) => $q->where('row_uuid', $uuid))
            ->when($filters['operation'] ?? null, fn($q, $op) => $q->where('operation', $op))
            ->when($filters['user_id'] ?? null, fn($q, $userId) => $q->where('user_id', $userId))
            ->when($filters['user_name'] ?? null, fn($q, $name) => $q->where('user_name', 'ilike', "%{$name}%"))
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function findById(int $id): ?SystemLog
    {
        return SystemLog::find($id);
    }

    public function findByIdOrFail(int $id): SystemLog
    {
        return SystemLog::findOrFail($id);
    }

    public function getByRowUuid(string $uuid, int $perPage = 15): LengthAwarePaginator
    {
        return SystemLog::query()
            ->where('row_uuid', $uuid)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
