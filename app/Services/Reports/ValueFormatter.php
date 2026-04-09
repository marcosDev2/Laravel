<?php

namespace App\Services\Reports;

use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;

class ValueFormatter
{
    public function format(mixed $value): string
    {
        if ($value === null) {
            return 'Não informado';
        }

        if (is_bool($value)) {
            return $value ? 'Sim' : 'Não';
        }

        if (is_string($value)) {
            return $this->formatString($value);
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_array($value) && $value === []) {
            return 'Não informado';
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'Não informado';
    }

    public function formatString(string $value): string
    {
        $sanitized = $this->sanitizeString($value);

        if ($sanitized === '') {
            return 'Não informado';
        }

        $formattedDate = $this->tryFormatDate($sanitized);

        return $formattedDate ?? $sanitized;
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
}
