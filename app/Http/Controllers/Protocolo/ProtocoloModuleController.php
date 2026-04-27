<?php

namespace App\Http\Controllers\Protocolo;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ProtocoloModuleController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'module' => 'Protocolo',
            'schema' => 'protocolo',
            'status' => 'ok',
        ]);
    }
}
