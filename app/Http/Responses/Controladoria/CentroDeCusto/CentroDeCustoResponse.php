<?php

namespace App\Http\Responses\Controladoria\CentroDeCusto;

use Illuminate\Http\Resources\Json\JsonResource;

class CentroDeCustoResponse extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'uuid' => $this->uuid,
            'descricao' => $this->descricao,
            'ativo' => $this->ativo,
            'empresas' => $this->whenLoaded('empresas', function () {
                return $this->empresas->map(function ($empresa) {
                    return [
                        'uuid' => $empresa->uuid,
                        'nome' => $empresa->pessoa->nome,
                        'ativo' => $empresa->pivot->ativo,
                    ];
                });
            }),
        ];
    }
}
