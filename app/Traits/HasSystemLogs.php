<?php

namespace App\Traits;

use App\Models\Logs\SystemLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait HasSystemLogs
{
    private const SENSITIVE_FIELDS = [
        'password',
        'senha',
        'access_token',
        'refresh_token',
        'token',
        'authorization',
    ];

    public static function bootHasSystemLogs()
    {

        // CREATE
        static::created(function ($model) {
            $model->createSystemLog(
                'create',
                null,
                $model->getAttributes()
            );
        });

        // UPDATE
        static::updated(function ($model) {
            $changes = $model->getChanges();
            if (empty($changes))
                return;

            $old = [];
            foreach (array_keys($changes) as $field) {
                $old[$field] = $model->getOriginal($field);
            }

            $model->createSystemLog('update', $old, $changes);
        });

        // DELETE
        static::deleting(function ($model) {
            $model->createSystemLog(
                'delete',
                $model->getAttributes(),
                null
            );
        });

        // // RESTORE (SOFTDELETE)
        // if (method_exists(static::class, 'restored')) {
        //     static::restored(function ($model) {
        //         $model->createSystemLog(
        //             'restore',
        //             null,
        //             $model->getAttributes()
        //         );
        //     });
        // }
    }

    protected function createSystemLog(
        string $operation,
        ?array $oldValues,
        ?array $newValues
    ): void {
        if (static::class === SystemLog::class) {
            return;
        }

        $user = Auth::user();
        $request = request();

        $routeName = null;
        try {
            $routeName = \Route::currentRouteName();
        } catch (\Throwable $e) {
            // sem rota (jobs, seeds, etc)
        }

        $logData = [
            'model' => static::class,
            'table_name' => $this->getTable(),
            'row_uuid' => $this->getAttribute('uuid') ?? $this->uuid,
            'operation' => $operation,

            'user_id' => $user?->uuid,
            'user_name' => $user?->nome ?? $user?->name,

            'route' => $request?->path(),
            'route_name' => $routeName,
            'ip' => $request?->ip(),
            'user_agent' => $request?->userAgent(),

            'old_values' => $this->maskSensitiveData($oldValues),
            'new_values' => $this->maskSensitiveData($newValues),
        ];

        // Salva o log apenas após o commit da transação principal
        // Se houver rollback, o log não será salvo
        DB::afterCommit(function () use ($logData) {
            SystemLog::create($logData);
        });
    }

    protected function maskSensitiveData(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $payload[$key] = $this->maskSensitiveData($value);
                continue;
            }

            if (in_array(strtolower((string) $key), self::SENSITIVE_FIELDS, true)) {
                $payload[$key] = '[REDACTED]';
            }
        }

        return $payload;
    }
}
