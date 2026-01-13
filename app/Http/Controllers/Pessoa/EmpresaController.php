<?php

namespace App\Http\Controllers\Pessoa;
use App\Actions\Pessoa\Empresa\ListEmpresaAction;
use App\Http\Controllers\Controller;
use Request;

class EmpresaController extends Controller
{
    public function index(Request $request, ListEmpresaAction $action)
    {
        return response()->json(
            $action->execute()
        );
    }
}