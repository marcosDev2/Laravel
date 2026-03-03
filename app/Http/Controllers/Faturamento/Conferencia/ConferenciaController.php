<?php

namespace App\Http\Controllers\Faturamento\Conferencia;

use App\Actions\Faturamento\Conferencia\ListConferenciaAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ConferenciaController extends Controller
{
    public function __construct(private readonly ListConferenciaAction $listAction)
    {
    }

    public function index(Request $request)
    {
        return response()->json($this->listAction->execute($request->all()));
    }
}
