<?php

namespace App\Http\Controllers\Lancamento;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class LancamentoModuleController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'module' => 'Lancamento',
            'schema' => 'lancamento',
            'status' => 'ok',
        ]);
    }
}
