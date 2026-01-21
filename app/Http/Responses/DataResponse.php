<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class DataResponse
{
    public static function make(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => $data,
        ], $status);
    }
}
