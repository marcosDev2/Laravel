<?php

namespace App\Http\Controllers\Comercial;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ComercialModuleController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'module' => 'Comercial',
            'schema' => 'comercial',
            'status' => 'ok',
        ]);
    }
}
