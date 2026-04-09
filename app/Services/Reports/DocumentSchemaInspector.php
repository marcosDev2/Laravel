<?php

namespace App\Services\Reports;

class DocumentSchemaInspector
{
    /**
     * @return array{
     *     is_empty: bool,
     *     is_associative: bool,
     *     is_table: bool,
     *     is_primitive_list: bool,
     *     is_inconsistent_array: bool,
     *     columns: array<int, string>,
     *     item_count: int
     * }
     */
    public function inspectArray(array $value): array
    {
        $columns = $this->detectTableColumns($value);
        $isAssociative = $this->isAssociativeArray($value);
        $isPrimitiveList = $this->isPrimitiveListArray($value);

        return [
            'is_empty' => $value === [],
            'is_associative' => $isAssociative,
            'is_table' => $columns !== [],
            'is_primitive_list' => $isPrimitiveList,
            'is_inconsistent_array' => ! $isAssociative && ! $isPrimitiveList && $columns === [] && $value !== [],
            'columns' => $columns,
            'item_count' => count($value),
        ];
    }

    public function isAssociativeArray(array $value): bool
    {
        return ! array_is_list($value);
    }

    public function isPrimitiveListArray(array $value): bool
    {
        if ($value === []) {
            return false;
        }

        foreach ($value as $item) {
            if (is_array($item) || is_object($item)) {
                return false;
            }
        }

        return true;
    }

    public function isConsistentObjectArray(array $value): bool
    {
        return $this->detectTableColumns($value) !== [];
    }

    /**
     * @return array<int, string>
     */
    public function detectTableColumns(array $value): array
    {
        if ($value === []) {
            return [];
        }

        $expectedColumns = null;

        foreach ($value as $item) {
            if (! is_array($item) || $this->isAssociativeArray($item) === false || $item === []) {
                return [];
            }

            $columns = array_map('strval', array_keys($item));
            sort($columns);

            if ($expectedColumns === null) {
                $expectedColumns = $columns;
                continue;
            }

            if ($columns !== $expectedColumns) {
                return [];
            }
        }

        return $expectedColumns ?? [];
    }

    public function hasInconsistentArrayShape(array $value): bool
    {
        $inspection = $this->inspectArray($value);

        return $inspection['is_inconsistent_array'];
    }
}
