<?php

namespace App\Http\Requests\Faturamento\ParametroAppConsumo\Concerns;

trait NormalizesParametroAppConsumoInput
{
    protected function normalizeParametroAppConsumoInput(): void
    {
        foreach ([
            'tipo_parceiro',
            'produto_servicos_uuid',
            'pessoa_uuid',
            'tipo_pagamento_default',
            'parametro_app_consumo_default_uuid',
            'origem',
        ] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $value = trim((string) $this->input($field));
                $this->merge([$field => $value !== '' ? $value : null]);
            }
        }

        foreach ([
            'taxa',
            'max_consumos_total',
            'max_consumos_dia',
        ] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $value = trim((string) $this->input($field));
                $this->merge([$field => $value !== '' ? $value : null]);
            }
        }
    }
}
