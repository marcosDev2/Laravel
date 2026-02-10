<?php

namespace App\Support\Concerns;

use Illuminate\Support\Collection;

trait HandlesEmpresaUuidInput
{
    /**
     * Extracts normalized empresa UUIDs from a payload array. Returns null when no related key is present.
     */
    protected function resolveEmpresaUuidsFromPayload(array $payload): ?array
    {
        foreach ($this->empresaUuidKeys() as $key) {
            if (array_key_exists($key, $payload)) {
                return $this->normalizeEmpresaUuidsValue($payload[$key]);
            }
        }

        return null;
    }

    /**
     * Normalizes a list of empresa UUIDs coming in different formats (string, array, objects, collections).
     */
    protected function normalizeEmpresaUuidsValue(mixed $value): array
    {
        if ($value instanceof Collection) {
            $value = $value->all();
        }

        if (is_null($value) || $value === false) {
            return [];
        }

        if (is_string($value)) {
            $value = str_contains($value, ',') ? explode(',', $value) : [$value];
        } elseif (!is_array($value)) {
            return [];
        }

        $uuids = [];

        foreach ($value as $item) {
            if ($item instanceof Collection) {
                $item = $item->all();
            }

            $candidate = $this->extractEmpresaUuidFromItem($item);

            if ($candidate === null) {
                continue;
            }

            foreach (explode(',', $candidate) as $fragment) {
                $fragment = trim($fragment);
                if ($fragment !== '') {
                    $uuids[] = $fragment;
                }
            }
        }

        return array_values(array_unique($uuids));
    }

    /**
     * Keys accepted when retrieving empresa UUIDs from input payloads.
     */
    protected function empresaUuidKeys(): array
    {
        return ['empresa_uuids', 'empresas_uuid', 'empresa_uuid'];
    }

    private function extractEmpresaUuidFromItem(mixed $item): ?string
    {
        if (is_string($item)) {
            return trim($item);
        }

        if (is_array($item)) {
            $candidate = $item['uuid'] ?? $item['empresa_uuid'] ?? null;
            return is_string($candidate) ? trim($candidate) : null;
        }

        if (is_object($item)) {
            if (isset($item->uuid) && is_string($item->uuid)) {
                return trim($item->uuid);
            }

            if (isset($item->empresa_uuid) && is_string($item->empresa_uuid)) {
                return trim($item->empresa_uuid);
            }
        }

        return null;
    }
}
