<?php

namespace App\Services\Reports;

use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;

class ValueFormatter
{
    public function format(mixed $value, ?string $key = null): string
    {
        if ($value === null) {
            return 'Não informado';
        }

        if (is_bool($value)) {
            return $value ? 'Sim' : 'Não';
        }

        if (is_string($value)) {
            return $this->formatString($value, $key);
        }

        if (is_int($value) || is_float($value)) {
            return $this->formatNumber($value, $key);
        }

        if (is_array($value) && $value === []) {
            return 'Não informado';
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'Não informado';
    }

    public function formatString(string $value, ?string $key = null): string
    {
        $sanitized = $this->sanitizeString($value);

        if ($sanitized === '') {
            return 'Não informado';
        }

        $formattedDate = $this->tryFormatDate($sanitized);

        if ($formattedDate !== null) {
            return $formattedDate;
        }

        $formattedNumeric = $this->tryFormatNumericString($sanitized, $key);

        return $formattedNumeric ?? $sanitized;
    }

    public function sanitizeString(string $value): string
    {
        $sanitized = preg_replace('/[^\P{C}\t\n\r]/u', '', $value);

        if ($sanitized === null) {
            $sanitized = $value;
        }

        $sanitized = preg_replace('/[ \t]+/u', ' ', $sanitized);

        return trim((string) $sanitized);
    }

    public function tryFormatDate(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        foreach ($this->dateFormats() as $format => $outputFormat) {
            try {
                $date = Carbon::createFromFormat($format, $value);

                if ($date !== false && $date->format($format) === $value) {
                    return $date->format($outputFormat);
                }
            } catch (InvalidFormatException) {
                continue;
            }
        }

        try {
            $date = Carbon::parse($value);

            if ($this->looksLikeDate($value)) {
                return $this->outputFormatForParsedDate($value, $date->format('H:i:s') !== '00:00:00')
                    ? $date->format($this->outputFormatForParsedDate($value, $date->format('H:i:s') !== '00:00:00'))
                    : null;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function dateFormats(): array
    {
        return [
            'Y-m-d' => 'd/m/Y',
            'Y-m-d H:i' => 'd/m/Y H:i',
            'Y-m-d H:i:s' => 'd/m/Y H:i:s',
            DATE_ATOM => 'd/m/Y H:i:s',
            DATE_RFC3339 => 'd/m/Y H:i:s',
            'd/m/Y' => 'd/m/Y',
            'd/m/Y H:i' => 'd/m/Y H:i',
            'd/m/Y H:i:s' => 'd/m/Y H:i:s',
        ];
    }

    private function looksLikeDate(string $value): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}(?:[T\s]\d{2}:\d{2}(?::\d{2})?(?:Z|[+-]\d{2}:\d{2})?)?$/', $value)
            || (bool) preg_match('/^\d{2}\/\d{2}\/\d{4}(?:\s\d{2}:\d{2}(?::\d{2})?)?$/', $value);
    }

    private function outputFormatForParsedDate(string $value, bool $hasTime): ?string
    {
        if (! $this->looksLikeDate($value)) {
            return null;
        }

        return $hasTime ? 'd/m/Y H:i:s' : 'd/m/Y';
    }

    private function formatNumber(int|float $value, ?string $key = null): string
    {
        if (is_int($value)) {
            return $this->shouldFormatAsBrazilianAmount($key)
                ? number_format($value, 2, ',', '.')
                : (string) $value;
        }

        if ($this->shouldFormatAsBrazilianAmount($key)) {
            return number_format($value, 2, ',', '.');
        }

        return $this->formatDecimalPreservingPrecision($value);
    }

    private function tryFormatNumericString(string $value, ?string $key = null): ?string
    {
        if (! $this->shouldFormatAsBrazilianAmount($key)) {
            return null;
        }

        if (! preg_match('/^-?\d+(?:[.,]\d+)?$/', $value)) {
            return null;
        }

        $normalized = str_replace(',', '.', $value);

        if (! is_numeric($normalized)) {
            return null;
        }

        $decimalPlaces = $this->numericStringDecimalPlaces($value);
        $decimalPlaces = $decimalPlaces > 0 ? $decimalPlaces : 2;

        return number_format((float) $normalized, $decimalPlaces, ',', '.');
    }

    private function numericStringDecimalPlaces(string $value): int
    {
        if (! str_contains($value, '.') && ! str_contains($value, ',')) {
            return 0;
        }

        $separatorPosition = max(
            strrpos($value, '.') ?: 0,
            strrpos($value, ',') ?: 0,
        );

        $decimalPart = substr($value, $separatorPosition + 1);

        return preg_match('/^\d+$/', $decimalPart) === 1 ? strlen($decimalPart) : 0;
    }

    private function shouldFormatAsBrazilianAmount(?string $key): bool
    {
        if ($key === null) {
            return false;
        }

        $normalizedKey = $this->normalizeKey($key);

        if ($normalizedKey === '') {
            return false;
        }

        return (bool) preg_match(
            '/(?:^|_)(valor|preco|preco_unitario|taxa|saldo|montante|custo|debito|credito|pag|pagamento|receb|liquido|bruto|despesa|multa|juros)(?:_|$)/',
            $normalizedKey,
        );
    }

    private function normalizeKey(string $key): string
    {
        $normalized = mb_strtolower(trim($key));
        $normalized = preg_replace('/[^a-z0-9]+/u', '_', $normalized);

        return trim((string) $normalized, '_');
    }

    private function formatDecimalPreservingPrecision(float $value): string
    {
        $formatted = number_format($value, 6, '.', '');
        $formatted = rtrim(rtrim($formatted, '0'), '.');

        if ($formatted === '-0') {
            return '0';
        }

        return str_replace('.', ',', $formatted);
    }
}
