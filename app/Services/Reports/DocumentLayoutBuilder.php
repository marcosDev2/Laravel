<?php

namespace App\Services\Reports;

use Illuminate\Support\Str;

class DocumentLayoutBuilder
{
    public function __construct(
        private readonly ValueFormatter $valueFormatter = new ValueFormatter(),
    ) {}

    public function build(array $normalizedDocument, array $document = []): array
    {
        $documentNode = $this->buildNode($normalizedDocument);
        $blocks = $documentNode['component'] === 'section'
            ? $documentNode['children']
            : [$documentNode];

        return [
            'title' => $document['title'] ?? 'Documento dinâmico',
            'subtitle' => $document['subtitle'] ?? null,
            'generated_at' => now()->format('d/m/Y H:i:s'),
            'document' => $documentNode,
            'blocks' => $blocks,
            'meta' => [
                'root_component' => $documentNode['component'],
                'total_blocks' => count($blocks),
                'hide_empty' => (bool) ($document['hide_empty'] ?? false),
            ],
        ];
    }

    private function buildNode(array $node): array
    {
        return match ($node['type'] ?? 'field') {
            'section' => $this->buildSection($node),
            'table' => $this->buildTable($node),
            'list' => $this->buildList($node),
            'empty' => $this->buildEmpty($node),
            default => $this->buildField($node),
        };
    }

    private function buildSection(array $node): array
    {
        $children = array_map(
            fn (array $child): array => $this->buildNode($child),
            $this->children($node),
        );

        return [
            'component' => 'section',
            'key' => $this->key($node),
            'label' => $this->label($node),
            'depth' => $this->depth($node),
            'children' => $children,
            'meta' => array_merge($this->meta($node), [
                'child_count' => count($children),
            ]),
        ];
    }

    private function buildTable(array $node): array
    {
        $columns = $this->normalizeColumns($node);
        $rows = [];

        foreach ($this->children($node) as $rowNode) {
            if (! $this->isRenderableTableRow($rowNode, $columns)) {
                return $this->buildTableFallback($node, 'invalid_row_structure');
            }

            $rowChildrenByKey = $this->indexChildrenByKey($rowNode);
            $cells = [];

            foreach ($columns as $column) {
                if (! array_key_exists($column, $rowChildrenByKey)) {
                    return $this->buildTableFallback($node, 'missing_column');
                }

                $cellNode = $rowChildrenByKey[$column];
                $cellLayout = $this->buildNode($cellNode);

                if (! in_array($cellLayout['component'], ['field', 'empty'], true)) {
                    return $this->buildTableFallback($node, 'complex_cell');
                }

                $cells[] = [
                    'key' => $column,
                    'label' => $cellLayout['label'],
                    'value' => $cellLayout['value'],
                    'raw_value' => $cellLayout['raw_value'],
                    'component' => $cellLayout['component'],
                ];
            }

            $rows[] = [
                'key' => $this->key($rowNode),
                'label' => $this->label($rowNode),
                'depth' => $this->depth($rowNode),
                'cells' => $cells,
                'meta' => $this->meta($rowNode),
            ];
        }

        return [
            'component' => 'table',
            'key' => $this->key($node),
            'label' => $this->label($node),
            'depth' => $this->depth($node),
            'headers' => $this->buildTableHeaders($columns, $rows),
            'rows' => $rows,
            'meta' => array_merge($this->meta($node), [
                'row_count' => count($rows),
                'column_count' => count($columns),
                'fallback' => false,
            ]),
        ];
    }

    private function buildList(array $node): array
    {
        $children = array_map(
            fn (array $child): array => $this->buildNode($child),
            $this->children($node),
        );

        return [
            'component' => 'list',
            'key' => $this->key($node),
            'label' => $this->label($node),
            'depth' => $this->depth($node),
            'items' => array_map(
                fn (array $child): array => $this->toListItem($child),
                $children,
            ),
            'meta' => array_merge($this->meta($node), [
                'item_count' => count($children),
            ]),
        ];
    }

    private function buildField(array $node): array
    {
        $rawValue = $node['value'] ?? null;

        return [
            'component' => 'field',
            'key' => $this->key($node),
            'label' => $this->label($node),
            'depth' => $this->depth($node),
            'value' => (string) (($node['meta']['formatted_value'] ?? null) ?: $this->valueFormatter->format($rawValue)),
            'raw_value' => $rawValue,
            'meta' => $this->meta($node),
        ];
    }

    private function buildEmpty(array $node): array
    {
        $rawValue = $node['value'] ?? null;

        return [
            'component' => 'empty',
            'key' => $this->key($node),
            'label' => $this->label($node),
            'depth' => $this->depth($node),
            'value' => (string) (($node['meta']['formatted_value'] ?? null) ?: $this->valueFormatter->format($rawValue)),
            'raw_value' => $rawValue,
            'meta' => $this->meta($node),
        ];
    }

    private function buildTableFallback(array $node, string $reason): array
    {
        $items = array_map(
            fn (array $child): array => $this->toListItem($this->buildNode($child)),
            $this->children($node),
        );

        return [
            'component' => 'list',
            'key' => $this->key($node),
            'label' => $this->label($node),
            'depth' => $this->depth($node),
            'items' => $items,
            'meta' => array_merge($this->meta($node), [
                'item_count' => count($items),
                'fallback' => true,
                'fallback_from' => 'table',
                'fallback_reason' => $reason,
            ]),
        ];
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array{cells: array<int, array{key: string, label: string, value: string, raw_value: mixed, component: string}>}>  $rows
     * @return array<int, array{key: string, label: string}>
     */
    private function buildTableHeaders(array $columns, array $rows): array
    {
        $firstRow = $rows[0]['cells'] ?? [];
        $labelsByKey = [];

        foreach ($firstRow as $cell) {
            $labelsByKey[$cell['key']] = $cell['label'];
        }

        return array_map(
            fn (string $column): array => [
                'key' => $column,
                'label' => $labelsByKey[$column] ?? Str::headline($column),
            ],
            $columns,
        );
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function isRenderableTableRow(array $rowNode, array $columns): bool
    {
        if (($rowNode['type'] ?? null) !== 'section') {
            return false;
        }

        if ($columns === []) {
            return false;
        }

        $childrenByKey = $this->indexChildrenByKey($rowNode);

        foreach ($columns as $column) {
            if (! array_key_exists($column, $childrenByKey)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, array>
     */
    private function indexChildrenByKey(array $node): array
    {
        $indexed = [];

        foreach ($this->children($node) as $child) {
            $indexed[$this->key($child)] = $child;
        }

        return $indexed;
    }

    /**
     * @return array<int, string>
     */
    private function normalizeColumns(array $node): array
    {
        $columns = $node['meta']['columns'] ?? [];

        if (! is_array($columns)) {
            return [];
        }

        return array_values(array_filter(
            array_map('strval', $columns),
            static fn (string $column): bool => $column !== '',
        ));
    }

    private function toListItem(array $node): array
    {
        $item = [
            'component' => $node['component'],
            'key' => $node['key'],
            'label' => $node['label'],
            'depth' => $node['depth'],
            'meta' => $node['meta'] ?? [],
        ];

        if (array_key_exists('value', $node)) {
            $item['value'] = $node['value'];
        }

        if (array_key_exists('raw_value', $node)) {
            $item['raw_value'] = $node['raw_value'];
        }

        if (isset($node['children']) && is_array($node['children'])) {
            $item['children'] = $node['children'];
        }

        if (isset($node['items']) && is_array($node['items'])) {
            $item['items'] = $node['items'];
        }

        if (isset($node['rows']) && is_array($node['rows'])) {
            $item['rows'] = $node['rows'];
        }

        if (isset($node['headers']) && is_array($node['headers'])) {
            $item['headers'] = $node['headers'];
        }

        return $item;
    }

    /**
     * @return array<int, array>
     */
    private function children(array $node): array
    {
        $children = $node['children'] ?? [];

        return is_array($children) ? array_values($children) : [];
    }

    private function key(array $node): string
    {
        return (string) ($node['key'] ?? '');
    }

    private function label(array $node): string
    {
        return (string) ($node['label'] ?? 'Campo');
    }

    private function depth(array $node): int
    {
        return (int) ($node['depth'] ?? 0);
    }

    private function meta(array $node): array
    {
        $meta = $node['meta'] ?? [];

        return is_array($meta) ? $meta : [];
    }
}
