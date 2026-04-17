<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\HistoricoTipo;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Repositories\Crm\EmpresaRepository;

class UpdateFinanceiroFaturaAction
{
    public function __construct(
        private readonly FinanceiroFaturaRepository $repository,
        private readonly EmpresaRepository $empresaRepository,
    )
    {
    }

    public function execute(array $data, string $uuid)
    {
        $fatura = $this->repository->findByUuidOrFail($uuid);

        if (array_key_exists('uuid_pessoa', $data) && !empty($data['uuid_pessoa'])) {
            $empresa = $this->empresaRepository->getByPessoaUuid((string) $data['uuid_pessoa']);
            $data['empresa_uuid'] = $empresa->uuid;
            $data['uuid_pessoa'] = $empresa->pessoa_uuid;
        }

        foreach ([
            'empresa_uuid',
            'pessoa_uuid',
            'historico_uuid',
            'categoria_financeira_uuid',
            'centro_custo_uuid',
            'conta_fluxo_uuid',
            'status_fatura_personalizado_uuid',
        ] as $key) {
            if (array_key_exists($key, $data) && empty($data[$key]) && !empty($fatura->{$key})) {
                unset($data[$key]);
            }
        }

        if (array_key_exists('tipo', $data) && $data['tipo'] !== null) {
            $data['tipo'] = HistoricoTipo::from((int) $data['tipo'])->value;
        }

        if (array_key_exists('adiantamento', $data)) {
            $data['adiantamento'] = (bool) $data['adiantamento'];
        }

        $this->repository->update($fatura, $data);

        return $fatura->fresh()->load(['anotacoes', 'anexos']);
    }
}
