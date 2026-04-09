<?php

namespace App\Actions\Posto;

use App\Models\Crm\Transportadora;
use App\Repositories\Crm\TransportadoraRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListTransportadorasAction
{
    public function __construct(
        private readonly TransportadoraRepository $transportadoraRepository,
    ) {
    }

    public function execute(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $paginator = $this->transportadoraRepository->paginate($filters, $perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(function (Transportadora $transportadora): array {
                $pessoa = $transportadora->pessoa;

                return [
                    'transportadora_uuid' => $transportadora->pessoa_uuid,
                    'razao_social_transportadora' => $pessoa?->nome,
                    'nome_fantasia_transportadora' => $pessoa?->juridica?->nome_fantasia,
                    'cpf_cnpj_transportadora' => $pessoa?->cpf_cnpj,
                    'internacional' => (bool) ($pessoa?->internacional ?? false),
                    'status_atividade' => ($pessoa?->ativo ?? false) ? 'A' : 'I',
                ];
            })
        );

        return $paginator;
    }
}
