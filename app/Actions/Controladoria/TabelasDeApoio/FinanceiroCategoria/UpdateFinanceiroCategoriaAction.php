<?php

namespace App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria;

use App\Enums\HistoricoTipo;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\FinanceiroCategoriaRepository;
use DomainException;

class UpdateFinanceiroCategoriaAction
{
    public function __construct(
        private HistoricoRepository $historicoRepository,
        private FinanceiroCategoriaRepository $financeiroCategoriaRepository
    ) {
    }

    public function execute(array $data, string $uuid): FinanceiroCategoria
    {
        $categoria = $this->financeiroCategoriaRepository->findByUuidOrFail($uuid);

        $currentHistoricoUuid = $categoria->historico_uuid;
        $historicoUuid = array_key_exists('historico_uuid', $data)
            ? $data['historico_uuid']
            : $currentHistoricoUuid;

        $historicoTipo = null;
        if ($historicoUuid) {
            $historico = $this->historicoRepository->findByUuid($historicoUuid);
            if (!$historico) {
                throw new DomainException('Histórico não encontrado.');
            }

            $historicoTipo = $historico->tipo instanceof HistoricoTipo
                ? $historico->tipo->value
                : ($historico->tipo !== null ? (int) $historico->tipo : null);

            if ($historicoTipo === null) {
                throw new DomainException('Histórico selecionado não possui tipo configurado.');
            }

            if ($historicoUuid !== $currentHistoricoUuid) {
                if ($this->financeiroCategoriaRepository->existsByHistoricoUuid($historicoUuid, $categoria->uuid)) {
                    throw new DomainException('Este histórico já está vinculado a outra categoria.');
                }
            }
        }

        $payload = [];

        if (array_key_exists('descricao', $data)) {
            $payload['descricao'] = $data['descricao'];
        }

        $payload['historico_uuid'] = $historicoUuid;

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        $tipo = array_key_exists('tipo', $data) ? $data['tipo'] : $categoria->tipo?->value;
        $tipo = $tipo === null ? null : (int) $tipo;

        if ($historicoTipo !== null) {
            if ($tipo !== null && $tipo !== $historicoTipo) {
                throw new DomainException('Tipo da categoria precisa ser igual ao tipo do histórico.');
            }
            $payload['tipo'] = $historicoTipo;
        } else {
            if ($tipo === null) {
                throw new DomainException('Tipo é obrigatório quando o histórico não é informado.');
            }
            $payload['tipo'] = $tipo;
        }

        $this->financeiroCategoriaRepository->update($categoria, $payload);

        return $categoria->refresh()->load('historico');
    }
}
