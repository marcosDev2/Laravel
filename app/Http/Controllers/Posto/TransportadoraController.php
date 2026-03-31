<?php

namespace App\Http\Controllers\Posto;

use App\Actions\Posto\ShowTransportadoraAction;
use App\Http\Controllers\Controller;
use App\Http\Responses\DataResponse;
use Illuminate\Http\JsonResponse;

class TransportadoraController extends Controller
{
    public function __construct(
        private readonly ShowTransportadoraAction $action,
    ) {}

    public function show(string $cpfCnpj): JsonResponse
    {
        return DataResponse::make($this->action->execute($cpfCnpj));
    }
}
