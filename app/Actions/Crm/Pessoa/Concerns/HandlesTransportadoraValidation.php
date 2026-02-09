<?php

namespace App\Actions\Crm\Pessoa\Concerns;

trait HandlesTransportadoraValidation
{
    protected function normalizeTransportadoraValidationData(
        array $transportadoraData,
        array $currentValues = []
    ): array
    {
        $flagMap = [
            'tipo_validacao_link' => 'validacao_link',
            'tipo_validacao_telefone' => 'validacao_telefone',
            'tipo_validacao_email' => 'validacao_email',
        ];

        foreach ($flagMap as $flag => $valueField) {
            $rawValue = $transportadoraData[$valueField] ?? $currentValues[$valueField] ?? null;
            $transportadoraData[$flag] = $this->castToBool($transportadoraData[$flag] ?? $currentValues[$flag] ?? false);
            $transportadoraData[$valueField] = $this->cleanString($rawValue);
        }

        return $transportadoraData;
    }

    private function castToBool(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function cleanString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $stringValue = is_string($value) ? trim($value) : (string) $value;

        return $stringValue === '' ? null : $stringValue;
    }
}
