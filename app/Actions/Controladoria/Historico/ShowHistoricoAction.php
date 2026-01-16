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

        // Evita lazy-loading em ambiente de testes mock-only: só lemos relações se já estiverem carregadas.
        $data['conta_debito_indice'] = $historico->relationLoaded('contaDebito') ? ($historico->contaDebito?->indice ?? null) : null;
        $data['conta_credito_indice'] = $historico->relationLoaded('contaCredito') ? ($historico->contaCredito?->indice ?? null) : null;

        // expose empresa_uuids array instead of single empresa_id (only if relation loaded)
        if ($historico->relationLoaded('empresas')) {
            $data['empresa_uuids'] = $historico->empresas->filter(fn($e) => ($e->pivot->ativo ?? false))->pluck('uuid')->all();
        } else {
            $data['empresa_uuids'] = [];
        }

        // remover campos internos que não devem ser expostos (opcional)
        unset($data['conta_debito_id'], $data['conta_credito_id'], $data['empresa_id']);

        return ['data' => $data];
    }
}
