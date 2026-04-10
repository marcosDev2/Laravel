<?php

namespace App\Services\Faturamento;

use App\Enums\HistoricoTipo;
use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use App\Models\Faturamento\ParametroFatura;
use DomainException;

class ParametroFaturaFinanceiroValidator
{
    private const REQUIRED_FIELDS = [
        'historico_uuid_lancamento',
        'categoria_financeira_uuid_lancamento',
        'centro_custo_uuid_lancamento',
        'conta_fluxo_uuid_lancamento',
        'historico_uuid_consumo',
        'categoria_financeira_uuid_consumo',
        'centro_custo_uuid_consumo',
        'conta_fluxo_uuid_consumo',
    ];

    public function validate(array $data): void
    {
        $this->assertComplete($data);
        $this->validateSide($data, 'lancamento', HistoricoTipo::ENTRADA, 'lancamento');
        $this->validateSide($data, 'consumo', HistoricoTipo::SAIDA, 'consumo');
    }

    public function validateParametro(ParametroFatura $parametro): void
    {
        $this->validate($parametro->only(self::REQUIRED_FIELDS));
    }

    private function assertComplete(array $data): void
    {
        foreach (self::REQUIRED_FIELDS as $field) {
            if (empty($data[$field])) {
                throw new DomainException(
                    'Parametro de faturamento sem configuracao financeira completa para lancamento e consumo.'
                );
            }
        }
    }

    private function validateSide(array $data, string $suffix, HistoricoTipo $expectedType, string $label): void
    {
        $historicoUuid = (string) $data["historico_uuid_{$suffix}"];
        $categoriaUuid = (string) $data["categoria_financeira_uuid_{$suffix}"];
        $centroUuid = (string) $data["centro_custo_uuid_{$suffix}"];
        $contaUuid = (string) $data["conta_fluxo_uuid_{$suffix}"];

        $historico = Historico::query()->where('uuid', $historicoUuid)->first();
        if (!$historico) {
            throw new DomainException("Historico financeiro de {$label} nao encontrado.");
        }

        if ((int) ($historico->tipo?->value ?? $historico->tipo) !== $expectedType->value) {
            throw new DomainException(
                sprintf(
                    'Historico financeiro de %s deve ser do tipo %s.',
                    $label,
                    $expectedType->name
                )
            );
        }

        $categoria = FinanceiroCategoria::query()->where('uuid', $categoriaUuid)->first();
        if (!$categoria) {
            throw new DomainException("Categoria financeira de {$label} nao encontrada.");
        }

        if ((int) ($categoria->tipo?->value ?? $categoria->tipo) !== $expectedType->value) {
            throw new DomainException(
                sprintf(
                    'Categoria financeira de %s deve ser do tipo %s.',
                    $label,
                    $expectedType->name
                )
            );
        }

        if (!empty($categoria->historico_uuid) && (string) $categoria->historico_uuid !== $historicoUuid) {
            throw new DomainException(
                "Categoria financeira de {$label} nao e compativel com o historico informado."
            );
        }

        if (!CentroDeCusto::query()->where('uuid', $centroUuid)->exists()) {
            throw new DomainException("Centro de custo de {$label} nao encontrado.");
        }

        if (!PlanoDeContas::query()->where('uuid', $contaUuid)->exists()) {
            throw new DomainException("Conta de fluxo de {$label} nao encontrada.");
        }
    }
}
