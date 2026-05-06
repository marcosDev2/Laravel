<?php

namespace App\Services\Protocolo;

class BarcodeService
{
    public function generate(int|string $numeroSequencial): string
    {
        $base = str_pad((string) $numeroSequencial, 12, '0', STR_PAD_LEFT);
        $digits = array_map('intval', str_split($base));

        $sum = 0;
        foreach ($digits as $index => $digit) {
            $sum += ($index % 2 === 0) ? $digit : $digit * 3;
        }

        $checkDigit = (10 - ($sum % 10)) % 10;

        return $base . (string) $checkDigit;
    }
}
