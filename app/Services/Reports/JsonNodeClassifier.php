<?php

namespace App\Services\Reports;

class JsonNodeClassifier
{
    public function __construct(
        private readonly DocumentSchemaInspector $schemaInspector = new DocumentSchemaInspector(),
    ) {}

    public function classify(mixed $value): string
    {
        if ($this->isEmpty($value)) {
            return 'empty';
        }

        if (is_array($value)) {
            $inspection = $this->schemaInspector->inspectArray($value);

            if ($inspection['is_associative']) {
                return 'section';
            }

            if ($inspection['is_table']) {
                return 'table';
            }

            if ($inspection['is_primitive_list']) {
                return 'list';
            }

            return 'section';
        }

        return 'field';
    }

    public function detectSourceType(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_array($value)) {
            return $this->schemaInspector->isAssociativeArray($value) ? 'object' : 'array';
        }

        return gettype($value);
    }

    public function detectEmptyKind(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_array($value)) {
            return $this->schemaInspector->isAssociativeArray($value) ? 'empty_object' : 'empty_array';
        }

        if (is_string($value)) {
            return 'empty_string';
        }

        return 'empty';
    }

    public function isEmpty(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_array($value)) {
            return $value === [];
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        return false;
    }
}
