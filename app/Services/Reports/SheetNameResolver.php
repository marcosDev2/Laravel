<?php

namespace App\Services\Reports;

use Illuminate\Support\Str;

class SheetNameResolver
{
    private const MAX_LENGTH = 31;

    public function resolve(string $name, array $usedNames = []): string
    {
        $base = $this->sanitize($name);
        $candidate = $base;
        $suffix = 2;

        while (in_array($candidate, $usedNames, true)) {
            $suffixLabel = '-'.$suffix;
            $candidate = Str::limit($base, self::MAX_LENGTH - strlen($suffixLabel), '')
                .$suffixLabel;
            $suffix++;
        }

        return $candidate;
    }

    private function sanitize(string $name): string
    {
        $sanitized = Str::of($name)
            ->ascii()
            ->replaceMatches('/[\[\]\*\/\\\\\?\:]+/', ' ')
            ->replaceMatches('/[^A-Za-z0-9 _-]+/', ' ')
            ->squish()
            ->trim()
            ->value();

        if ($sanitized === '') {
            $sanitized = 'Sheet';
        }

        return Str::limit($sanitized, self::MAX_LENGTH, '');
    }
}
