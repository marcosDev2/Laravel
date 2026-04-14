<?php

namespace App\Services\Reports;

use App\Services\Reports\Exceptions\JsonDocumentNormalizationException;
use Illuminate\Support\Str;

class JsonDocumentNormalizer
{
    private const DEFAULT_MAX_DEPTH = 10;

    private const DEFAULT_MAX_NODES = 1000000;

    public function __construct(
        private readonly JsonNodeClassifier $nodeClassifier = new JsonNodeClassifier(),
        private readonly DocumentSchemaInspector $schemaInspector = new DocumentSchemaInspector(),
        private readonly ValueFormatter $valueFormatter = new ValueFormatter(),
    ) {}

    public function normalize(mixed $payload, array $document = []): array
    {
        $context = [
            'max_depth' => $this->resolvePositiveInt($document['max_depth'] ?? null, self::DEFAULT_MAX_DEPTH),
            'max_nodes' => $this->resolvePositiveInt($document['max_nodes'] ?? null, self::DEFAULT_MAX_NODES),
            'node_count' => 0,
        ];

        $rootNode = $this->normalizeNode(
            key: 'root',
            value: $this->normalizeInputValue($payload),
            depth: 0,
            context: $context,
            rootLabel: $this->resolveRootLabel($document),
        );

        $rootNode['meta']['total_nodes'] = $context['node_count'];
        $rootNode['meta']['max_depth_allowed'] = $context['max_depth'];
        $rootNode['meta']['max_nodes_allowed'] = $context['max_nodes'];

        return $rootNode;
    }

    private function normalizeNode(
        string $key,
        mixed $value,
        int $depth,
        array &$context,
        ?string $rootLabel = null,
    ): array {
        $this->guardDepth($depth, $context['max_depth']);
        $this->incrementNodeCount($context);

        $value = $this->normalizeInputValue($value);
        $label = $depth === 0
            ? ($rootLabel ?? $this->humanizeKey($key, $depth))
            : $this->humanizeKey($key, $depth);
        $nodeType = $this->nodeClassifier->classify($value);

        if ($nodeType === 'empty') {
            return $this->makeEmptyNode($key, $label, $depth, $value);
        }

        if (is_array($value)) {
            if ($nodeType === 'table') {
                return $this->normalizeTableArray($key, $label, $value, $depth, $context);
            }

            if ($nodeType === 'list') {
                return $this->normalizePrimitiveList($key, $label, $value, $depth, $context);
            }

            if ($this->schemaInspector->isAssociativeArray($value)) {
                return $this->normalizeAssociativeArray($key, $label, $value, $depth, $context);
            }

            return $this->normalizeMixedArray($key, $label, $value, $depth, $context);
        }

        return $this->makeNode(
            type: 'field',
            key: $key,
            label: $label,
            depth: $depth,
            children: [],
            value: $value,
            meta: [
                'source_type' => $this->nodeClassifier->detectSourceType($value),
                'value_type' => gettype($value),
                'formatted_value' => $this->valueFormatter->format($value, $key),
            ],
        );
    }

    private function normalizeAssociativeArray(
        string $key,
        string $label,
        array $value,
        int $depth,
        array &$context,
    ): array {
        $children = [];

        foreach ($value as $childKey => $childValue) {
            $children[] = $this->normalizeNode(
                key: (string) $childKey,
                value: $childValue,
                depth: $depth + 1,
                context: $context,
            );
        }

        return $this->makeNode(
            type: 'section',
            key: $key,
            label: $label,
            depth: $depth,
            children: $children,
            value: null,
            meta: [
                'source_type' => 'object',
                'child_count' => count($children),
                'classification' => 'associative_array',
            ],
        );
    }

    private function normalizeTableArray(
        string $key,
        string $label,
        array $value,
        int $depth,
        array &$context,
    ): array {
        $columns = $this->schemaInspector->detectTableColumns($value);
        $rows = [];

        foreach ($value as $index => $row) {
            $normalizedRow = $this->normalizeInputValue($row);
            $children = [];

            foreach ($columns as $column) {
                $children[] = $this->normalizeNode(
                    key: $column,
                    value: $normalizedRow[$column] ?? null,
                    depth: $depth + 2,
                    context: $context,
                );
            }

            $rows[] = $this->makeNode(
                type: 'section',
                key: (string) $index,
                label: $this->humanizeKey((string) $index, $depth + 1),
                depth: $depth + 1,
                children: $children,
                value: null,
                meta: [
                    'source_type' => $this->nodeClassifier->detectSourceType($normalizedRow),
                    'row_index' => $index,
                    'classification' => 'table_row',
                ],
            );
        }

        return $this->makeNode(
            type: 'table',
            key: $key,
            label: $label,
            depth: $depth,
            children: $rows,
            value: null,
            meta: [
                'source_type' => 'array',
                'row_count' => count($rows),
                'columns' => $columns,
                'classification' => 'consistent_object_array',
            ],
        );
    }

    private function normalizePrimitiveList(
        string $key,
        string $label,
        array $value,
        int $depth,
        array &$context,
    ): array {
        $children = [];

        foreach ($value as $index => $item) {
            $children[] = $this->normalizeNode(
                key: (string) $index,
                value: $item,
                depth: $depth + 1,
                context: $context,
            );
        }

        return $this->makeNode(
            type: 'list',
            key: $key,
            label: $label,
            depth: $depth,
            children: $children,
            value: array_values($value),
            meta: [
                'source_type' => 'array',
                'item_count' => count($children),
                'classification' => 'primitive_array',
                'formatted_values' => array_map(
                    fn (mixed $item): string => $this->valueFormatter->format($item, $key),
                    array_values($value),
                ),
            ],
        );
    }

    private function normalizeMixedArray(
        string $key,
        string $label,
        array $value,
        int $depth,
        array &$context,
    ): array {
        $children = [];

        foreach ($value as $index => $item) {
            $children[] = $this->normalizeNode(
                key: (string) $index,
                value: $item,
                depth: $depth + 1,
                context: $context,
            );
        }

        return $this->makeNode(
            type: 'section',
            key: $key,
            label: $label,
            depth: $depth,
            children: $children,
            value: null,
            meta: [
                'source_type' => 'array',
                'child_count' => count($children),
                'classification' => 'mixed_array',
            ],
        );
    }

    private function makeNode(
        string $type,
        string $key,
        string $label,
        int $depth,
        array $children,
        mixed $value,
        array $meta,
    ): array {
        return [
            'type' => $type,
            'key' => $key,
            'label' => $label,
            'depth' => $depth,
            'children' => $children,
            'value' => $value,
            'meta' => $meta,
        ];
    }

    private function makeEmptyNode(string $key, string $label, int $depth, mixed $value): array
    {
        return $this->makeNode(
            type: 'empty',
            key: $key,
            label: $label,
            depth: $depth,
            children: [],
            value: $value,
            meta: [
                'source_type' => $this->nodeClassifier->detectSourceType($value),
                'empty_kind' => $this->nodeClassifier->detectEmptyKind($value),
                'formatted_value' => $this->valueFormatter->format($value, $key),
            ],
        );
    }

    private function normalizeInputValue(mixed $value): mixed
    {
        if ($value instanceof \JsonSerializable) {
            $value = $value->jsonSerialize();
        }

        if ($value instanceof \stdClass) {
            $normalizedObject = [];

            foreach (get_object_vars($value) as $objectKey => $objectValue) {
                $normalizedObject[$objectKey] = $this->normalizeInputValue($objectValue);
            }

            return $normalizedObject;
        }

        if (is_array($value)) {
            $normalized = [];

            foreach ($value as $key => $item) {
                $normalized[$key] = $this->normalizeInputValue($item);
            }

            return $normalized;
        }

        return $value;
    }

    private function humanizeKey(string $key, int $depth): string
    {
        if ($depth === 0 && $key === 'root') {
            return 'Documento';
        }

        if (ctype_digit($key)) {
            return 'Item '.(((int) $key) + 1);
        }

        $headline = Str::headline(str_replace('.', ' ', $key));

        return $headline !== '' ? $headline : 'Campo';
    }

    private function resolveRootLabel(array $document): string
    {
        $title = trim((string) ($document['title'] ?? ''));

        return $title !== '' ? $title : 'Documento';
    }

    private function resolvePositiveInt(mixed $value, int $default): int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }

        return $default;
    }

    private function guardDepth(int $depth, int $maxDepth): void
    {
        if ($depth > $maxDepth) {
            throw new JsonDocumentNormalizationException(
                sprintf('Profundidade máxima excedida. Limite permitido: %d.', $maxDepth)
            );
        }
    }

    private function incrementNodeCount(array &$context): void
    {
        $context['node_count']++;

        if ($context['node_count'] > $context['max_nodes']) {
            throw new JsonDocumentNormalizationException(
                sprintf('Quantidade máxima de nós excedida. Limite permitido: %d.', $context['max_nodes'])
            );
        }
    }
}
