<?php

namespace App\Actions\Controladoria\Historico;

use App\Repositories\Controladoria\HistoricoRepository;
use DomainException;

class ShowHistoricoAction
{
    public function __construct(private HistoricoRepository $repo)
    {
    }

    public function execute(string $uuid): array
    {
        $historico = $this->repo->findByUuid($uuid);
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        // Normaliza a saída para expor 'indice' das contas ao invés dos IDs
        $data = $historico->toArray();

        // Se as relações estiverem carregadas ou disponíveis, substitui os ids pelos indices
        $data['conta_debito_indice'] = $historico->contaDebito?->indice ?? null;
        $data['conta_credito_indice'] = $historico->contaCredito?->indice ?? null;

        // remover campos internos que não devem ser expostos (opcional)
        unset($data['conta_debito_id'], $data['conta_credito_id']);

        return ['data' => $data];
    }
}
