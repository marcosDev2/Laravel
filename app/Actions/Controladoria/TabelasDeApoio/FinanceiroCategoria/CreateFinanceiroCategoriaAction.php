<?php

namespace App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria;

use App\Enums\HistoricoTipo;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\FinanceiroCategoriaRepository;
use DomainException;
use Illuminate\Support\Str;

class CreateFinanceiroCategoriaAction
{
    public function __construct(
        private HistoricoRepository $historicoRepository,
        private FinanceiroCategoriaRepository $financeiroCategoriaRepository
    ) {
    }

    public function execute(array $data): FinanceiroCategoria
    {
        if (empty($data['uuid'])) {
            $data['uuid'] = (string) Str::uuid();
        }

        $data['ativo'] = array_key_exists('ativo', $data)
            ? (bool) $data['ativo']
            : true;

        $historicoUuid = $data['historico_uuid'] ?? null;
        if (!$historicoUuid) {
            throw new DomainException('Histórico é obrigatório.');
        }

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

        if (array_key_exists('tipo', $data) && $data['tipo'] !== null) {
            $categoriaTipo = (int) $data['tipo'];
            if ($categoriaTipo !== $historicoTipo) {
                throw new DomainException('Tipo da categoria precisa ser igual ao tipo do histórico.');
            }
        } else {
            $data['tipo'] = $historicoTipo;
        }

        if ($this->financeiroCategoriaRepository->existsByHistoricoUuid($historico->uuid)) {
            throw new DomainException('Este histórico já está vinculado a outra categoria.');
        }

        $categoria = $this->financeiroCategoriaRepository->create($data);

        return $categoria->load('historico');
    }
}
