<?php

namespace App\Services\Reports;

class ExcelValueSanitizer
{
    public function sanitize(mixed $value): mixed
    {
        if ($value === null || is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? 'Sim' : 'Não';
        }

        if (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $string = (string) $value;

        if ($string === '') {
            return $string;
        }

        $firstCharacter = $string[0];

        if (in_array($firstCharacter, ['=', '+', '-', '@'], true)) {
            return "'".$string;
        }

        return $string;
    }
}
