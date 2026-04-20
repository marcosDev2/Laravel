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
            'header' => is_array($document['header'] ?? null) ? $document['header'] : [],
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

        if ($this->isMixedArraySection($node, $children)) {
            $structuredObjectList = $this->buildStructuredObjectListFromMixedArray($node, $children);

            if ($structuredObjectList !== null) {
                return $structuredObjectList;
            }

            return $this->buildMixedList($node, $children);
        }

        [$simpleChildren, $complexChildren] = $this->partitionChildren($children);
        $summaryFields = array_map(
            fn (array $child): array => $this->toDetailItem($child),
            $simpleChildren,
        );

        if ($complexChildren === [] && $summaryFields !== []) {
            return [
                'component' => 'details',
                'key' => $this->key($node),
                'label' => $this->label($node),
                'depth' => $this->depth($node),
                'fields' => $summaryFields,
                'meta' => array_merge($this->meta($node), [
                    'field_count' => count($summaryFields),
                    'presentation' => $this->detailsPresentation($node, $summaryFields),
                ]),
            ];
        }

        return [
            'component' => 'section',
            'key' => $this->key($node),
            'label' => $this->label($node),
            'depth' => $this->depth($node),
            'children' => $complexChildren,
            'summary_fields' => $summaryFields,
            'meta' => array_merge($this->meta($node), [
                'child_count' => count($complexChildren),
                'summary_field_count' => count($summaryFields),
                'presentation' => $this->sectionPresentation($node, $complexChildren, $summaryFields),
            ]),
        ];
    }

    private function buildTable(array $node): array
    {
        $columns = $this->normalizeColumns($node);
        $rows = [];
        $preparedRows = [];

        foreach ($this->children($node) as $rowNode) {
            if (! $this->isRenderableTableRow($rowNode, $columns)) {
                return $this->buildTableFallback($node, 'invalid_row_structure');
            }

            $rowChildrenByKey = $this->indexChildrenByKey($rowNode);
            $cells = [];
            $fieldLayouts = [];
            $complexChildren = [];

            foreach ($columns as $column) {
                if (! array_key_exists($column, $rowChildrenByKey)) {
                    return $this->buildTableFallback($node, 'missing_column');
                }

                $cellNode = $rowChildrenByKey[$column];
                $cellLayout = $this->buildNode($cellNode);

                if (! in_array($cellLayout['component'], ['field', 'empty'], true)) {
                    $complexChildren[] = $cellLayout;

                    continue;
                }

                $fieldLayouts[] = $cellLayout;
                $cells[] = [
                    'key' => $column,
                    'label' => $cellLayout['label'],
                    'value' => $cellLayout['value'],
                    'raw_value' => $cellLayout['raw_value'],
                    'component' => $cellLayout['component'],
                ];
            }

            $preparedRows[] = [
                'row' => [
                    'key' => $this->key($rowNode),
                    'label' => $this->label($rowNode),
                    'depth' => $this->depth($rowNode),
                    'cells' => $cells,
                    'meta' => $this->meta($rowNode),
                ],
                'field_layouts' => $fieldLayouts,
                'complex_children' => $complexChildren,
            ];

            $rows[] = [
                'key' => $this->key($rowNode),
                'label' => $this->label($rowNode),
                'depth' => $this->depth($rowNode),
                'cells' => $cells,
                'meta' => $this->meta($rowNode),
            ];
        }

        if ($this->shouldRenderComplexTableAsGroupedRecords($preparedRows)) {
            return $this->buildComplexTableGroupedRecords($node, $preparedRows);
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

    /**
     * @param  array<int, array{row: array, field_layouts: array<int, array>, complex_children: array<int, array>}>  $preparedRows
     */
    private function shouldRenderComplexTableAsGroupedRecords(array $preparedRows): bool
    {
        $hasComplexChildren = false;

        foreach ($preparedRows as $preparedRow) {
            if ($preparedRow['complex_children'] === []) {
                continue;
            }

            if ($preparedRow['field_layouts'] === []) {
                return false;
            }

            $hasComplexChildren = true;
        }

        return $hasComplexChildren;
    }

    /**
     * @param  array<int, array{row: array, field_layouts: array<int, array>, complex_children: array<int, array>}>  $preparedRows
     */
    private function buildComplexTableGroupedRecords(array $node, array $preparedRows): array
    {
        $items = array_map(
            fn (array $preparedRow): array => $this->toListItem(
                $this->buildGroupedRecordSection($preparedRow)
            ),
            $preparedRows,
        );

        return [
            'component' => 'list',
            'key' => $this->key($node),
            'label' => $this->label($node),
            'depth' => $this->depth($node),
            'items' => $items,
            'meta' => array_merge($this->meta($node), [
                'item_count' => count($items),
                'fallback' => false,
                'derived_from' => 'table',
                'presentation' => 'grouped-records',
            ]),
        ];
    }

    /**
     * @param  array{row: array, field_layouts: array<int, array>, complex_children: array<int, array>}  $preparedRow
     */
    private function buildGroupedRecordSection(array $preparedRow): array
    {
        [$label, $summaryFields] = $this->extractGroupedRecordHeader(
            $preparedRow['row'],
            $preparedRow['field_layouts'],
        );
        $complexChildren = $preparedRow['complex_children'];
        $rowMeta = $preparedRow['row']['meta'] ?? [];

        return [
            'component' => 'section',
            'key' => $preparedRow['row']['key'],
            'label' => $label,
            'depth' => $preparedRow['row']['depth'],
            'children' => $complexChildren,
            'summary_fields' => $summaryFields,
            'meta' => array_merge($rowMeta, [
                'child_count' => count($complexChildren),
                'summary_field_count' => count($summaryFields),
                'page_break_before' => (($rowMeta['row_index'] ?? 0) > 0),
                'presentation' => $this->sectionPresentation(
                    [
                        'depth' => $preparedRow['row']['depth'],
                    ],
                    $complexChildren,
                    $summaryFields,
                ),
            ]),
        ];
    }

    /**
     * @param  array{key: string, label: string, depth: int, cells: array<int, array>, meta: array}  $row
     * @param  array<int, array>  $fieldLayouts
     * @return array{0: string, 1: array<int, array{key: string, label: string, value: string, raw_value: mixed, component: string}>}
     */
    private function extractGroupedRecordHeader(array $row, array $fieldLayouts): array
    {
        $preferredKeys = [
            'razao_social',
            'nome',
            'empresa',
            'transportadora',
            'cliente',
            'fornecedor',
            'posto',
        ];
        $label = '';
        $summaryFields = [];

        foreach ($fieldLayouts as $fieldLayout) {
            $fieldKey = $fieldLayout['key'] ?? '';

            if ($label === ''
                && in_array($fieldKey, $preferredKeys, true)
                && trim((string) ($fieldLayout['value'] ?? '')) !== '') {
                $label = (string) $fieldLayout['value'];

                continue;
            }

            $summaryFields[] = $this->toDetailItem($fieldLayout);
        }

        if ($label === '' && ! preg_match('/^Item\s+\d+$/', $row['label'])) {
            $label = $row['label'];
        }

        return [$label, $summaryFields];
    }

    private function buildList(array $node): array
    {
        $children = array_map(
            fn (array $child): array => $this->buildNode($child),
            $this->children($node),
        );
        $items = array_map(
            fn (array $child): array => $this->toListItem($child),
            $children,
        );
        $presentation = $this->listPresentation($items);

        return [
            'component' => 'list',
            'key' => $this->key($node),
            'label' => $this->label($node),
            'depth' => $this->depth($node),
            'items' => $items,
            'meta' => array_merge($this->meta($node), [
                'item_count' => count($children),
                'presentation' => $presentation,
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
            'value' => (string) (($node['meta']['formatted_value'] ?? null) ?: $this->valueFormatter->format($rawValue, $this->key($node))),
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
            'value' => (string) (($node['meta']['formatted_value'] ?? null) ?: $this->valueFormatter->format($rawValue, $this->key($node))),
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
                'presentation' => 'mixed',
            ]),
        ];
    }

    /**
     * @param  array<int, array>  $children
     * @return array{0: array<int, array>, 1: array<int, array>}
     */
    private function partitionChildren(array $children): array
    {
        $simpleChildren = [];
        $complexChildren = [];

        foreach ($children as $child) {
            if ($this->isSimpleComponent($child)) {
                $simpleChildren[] = $child;

                continue;
            }

            $complexChildren[] = $child;
        }

        return [$simpleChildren, $complexChildren];
    }

    /**
     * @param  array<int, array>  $children
     * @param  array<int, array{key: string, label: string, value: string, raw_value: mixed, component: string}>  $summaryFields
     */
    private function sectionPresentation(array $node, array $children, array $summaryFields): string
    {
        if ($this->depth($node) >= 3) {
            return 'nested-light';
        }

        if ($summaryFields !== [] && $children !== []) {
            return 'summary';
        }

        return 'default';
    }

    /**
     * @param  array<int, array>  $children
     */
    private function buildMixedList(array $node, array $children): array
    {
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
                'presentation' => 'mixed',
            ]),
        ];
    }

    /**
     * @param  array<int, array>  $children
     */
    private function buildStructuredObjectListFromMixedArray(array $node, array $children): ?array
    {
        if ($children === []) {
            return null;
        }

        $detailsChildren = [];

        foreach ($children as $child) {
            if (($child['component'] ?? null) !== 'details') {
                return null;
            }

            $detailsChildren[] = $child;
        }

        $groupedDetails = [];

        foreach ($detailsChildren as $detail) {
            $signature = $this->detailFieldSignature($detail);

            if ($signature === '') {
                return null;
            }

            if (! isset($groupedDetails[$signature])) {
                $groupedDetails[$signature] = [
                    'count' => 0,
                    'details' => [],
                    'field_count' => count($detail['fields'] ?? []),
                ];
            }

            $groupedDetails[$signature]['count']++;
            $groupedDetails[$signature]['details'][] = $detail;
        }

        uasort($groupedDetails, function (array $left, array $right): int {
            $countComparison = $right['count'] <=> $left['count'];

            if ($countComparison !== 0) {
                return $countComparison;
            }

            return $right['field_count'] <=> $left['field_count'];
        });

        $dominantGroup = reset($groupedDetails);

        if (! is_array($dominantGroup) || ($dominantGroup['count'] ?? 0) < 2 || ($dominantGroup['field_count'] ?? 0) < 2) {
            return null;
        }

        $dominantDetails = $dominantGroup['details'] ?? [];
        $remainingDetails = [];
        $dominantSignature = $this->detailFieldSignature($dominantDetails[0]);

        foreach ($detailsChildren as $detail) {
            if ($this->detailFieldSignature($detail) === $dominantSignature) {
                continue;
            }

            if (count($detail['fields'] ?? []) !== 1) {
                return null;
            }

            $remainingDetails[] = $detail;
        }

        $childrenBlocks = [
            $this->buildTableFromDetailCollection($node, $dominantDetails),
        ];

        if ($remainingDetails !== []) {
            $childrenBlocks[] = $this->buildDetailsSummaryFromDetailCollection($node, $remainingDetails);
        }

        return [
            'component' => 'section',
            'key' => $this->key($node),
            'label' => $this->label($node),
            'depth' => $this->depth($node),
            'children' => $childrenBlocks,
            'summary_fields' => [],
            'meta' => array_merge($this->meta($node), [
                'child_count' => count($childrenBlocks),
                'summary_field_count' => 0,
                'presentation' => 'default',
                'derived_from' => 'mixed_array',
            ]),
        ];
    }

    private function buildTableFromDetailCollection(array $node, array $details): array
    {
        $firstFields = $details[0]['fields'] ?? [];
        $headers = array_map(
            fn (array $field): array => [
                'key' => (string) ($field['key'] ?? ''),
                'label' => (string) ($field['label'] ?? 'Campo'),
            ],
            $firstFields,
        );
        $rows = [];

        foreach ($details as $index => $detail) {
            $fields = $detail['fields'] ?? [];
            $cells = array_map(
                fn (array $field): array => [
                    'key' => (string) ($field['key'] ?? ''),
                    'label' => (string) ($field['label'] ?? 'Campo'),
                    'value' => (string) ($field['value'] ?? ''),
                    'raw_value' => $field['raw_value'] ?? null,
                    'component' => (string) ($field['component'] ?? 'field'),
                ],
                $fields,
            );

            $rows[] = [
                'key' => (string) ($detail['key'] ?? $index),
                'label' => (string) ($detail['label'] ?? ''),
                'depth' => (int) ($detail['depth'] ?? ($this->depth($node) + 2)),
                'cells' => $cells,
                'meta' => $detail['meta'] ?? [],
            ];
        }

        return [
            'component' => 'table',
            'key' => $this->key($node),
            'label' => $this->depth($node) === 0 ? '' : $this->label($node),
            'depth' => $this->depth($node) + 1,
            'headers' => $headers,
            'rows' => $rows,
            'meta' => array_merge($this->meta($node), [
                'row_count' => count($rows),
                'column_count' => count($headers),
                'fallback' => false,
                'derived_from' => 'mixed_array',
            ]),
        ];
    }

    private function buildDetailsSummaryFromDetailCollection(array $node, array $details): array
    {
        $fields = [];

        foreach ($details as $detail) {
            foreach (($detail['fields'] ?? []) as $field) {
                $fields[] = [
                    'key' => (string) ($field['key'] ?? ''),
                    'label' => (string) ($field['label'] ?? 'Campo'),
                    'value' => (string) ($field['value'] ?? ''),
                    'raw_value' => $field['raw_value'] ?? null,
                    'component' => (string) ($field['component'] ?? 'field'),
                ];
            }
        }

        return [
            'component' => 'details',
            'key' => $this->key($node).'_summary',
            'label' => 'Resumo',
            'depth' => $this->depth($node) + 1,
            'fields' => $fields,
            'meta' => [
                'field_count' => count($fields),
                'presentation' => 'details',
                'derived_from' => 'mixed_array',
            ],
        ];
    }

    private function detailFieldSignature(array $detail): string
    {
        $fields = $detail['fields'] ?? [];

        if (! is_array($fields) || $fields === []) {
            return '';
        }

        return implode('|', array_map(
            static fn (array $field): string => (string) ($field['key'] ?? ''),
            $fields,
        ));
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
        $displayLabel = trim((string) ($node['label'] ?? '')) !== ''
            && ! preg_match('/^Item\s+\d+$/', (string) ($node['label'] ?? ''));

        $item = [
            'component' => $node['component'],
            'key' => $node['key'],
            'label' => $node['label'],
            'depth' => $node['depth'],
            'display_label' => $displayLabel,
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

        if (isset($node['summary_fields']) && is_array($node['summary_fields'])) {
            $item['summary_fields'] = $node['summary_fields'];
        }

        if (isset($node['fields']) && is_array($node['fields'])) {
            $item['fields'] = $node['fields'];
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
     * @param  array<int, array>  $items
     */
    private function listPresentation(array $items): string
    {
        if ($items === []) {
            return 'bullets';
        }

        $allSimple = true;
        $allShort = true;

        foreach ($items as $item) {
            if (! in_array($item['component'] ?? null, ['field', 'empty'], true)) {
                $allSimple = false;
                break;
            }

            $value = (string) ($item['value'] ?? '');

            if (mb_strlen($value) > 24) {
                $allShort = false;
            }
        }

        if (! $allSimple) {
            return 'structured';
        }

        return $allShort ? 'badges' : 'bullets';
    }

    private function toDetailItem(array $node): array
    {
        return [
            'key' => $node['key'],
            'label' => $node['label'],
            'value' => $node['value'] ?? '',
            'raw_value' => $node['raw_value'] ?? null,
            'component' => $node['component'] ?? 'field',
        ];
    }

    /**
     * @param  array<int, array{key: string, label: string, value: string, raw_value: mixed, component: string}>  $fields
     */
    private function detailsPresentation(array $node, array $fields): string
    {
        $normalizedKey = Str::snake($this->key($node));

        if (in_array($normalizedKey, ['totals', 'total', 'resumo', 'summary'], true)) {
            return 'totals';
        }

        foreach ($fields as $field) {
            $fieldKey = Str::snake((string) ($field['key'] ?? ''));

            if (preg_match('/(^total|_total$|count$|_count$|quantidade_total|valor_total|extenso)/', $fieldKey) === 1) {
                return 'totals';
            }
        }

        return 'details';
    }

    private function isMixedArraySection(array $node, array $children): bool
    {
        if (($this->meta($node)['classification'] ?? null) !== 'mixed_array') {
            return false;
        }

        if ($children === []) {
            return false;
        }

        foreach ($children as $child) {
            if (! $this->isNumericLikeKey($child['key'] ?? null)) {
                return false;
            }
        }

        return true;
    }

    private function isSimpleComponent(array $node): bool
    {
        return in_array($node['component'] ?? null, ['field', 'empty'], true);
    }

    private function isNumericLikeKey(mixed $key): bool
    {
        return is_int($key) || (is_string($key) && preg_match('/^\d+$/', $key) === 1);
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
