<?php

namespace App\Services\Reports;

use InvalidArgumentException;

class JsonTabularProjectionBuilder
{
    public function __construct(
        private readonly SheetNameResolver $sheetNameResolver = new SheetNameResolver(),
        private readonly ExcelValueSanitizer $excelValueSanitizer = new ExcelValueSanitizer(),
        private readonly ProjectionEstimator $projectionEstimator = new ProjectionEstimator(),
    ) {}

    /**
     * @return array{
     *     strategy: string,
     *     sheets: array<int, array{
     *         name: string,
     *         headings: array<int, string>,
     *         rows: array<int, array<int, mixed>>,
     *         meta: array<string, mixed>
     *     }>
     * }
     */
    public function build(mixed $payload, array $options = []): array
    {
        $normalized = $this->normalizeInputValue($payload);
        $strategy = (string) ($options['strategy'] ?? 'auto');
        $strategy = $strategy === 'auto'
            ? $this->projectionEstimator->recommendStrategy(
                $normalized,
                $this->projectionEstimator->discoverObjectArrayPaths($normalized),
            )
            : $strategy;

        $defaults = [
            'delimiter' => '; ',
            'max_depth' => 10,
            'max_rows_per_sheet' => 200000,
            'max_columns' => 500,
            'max_sheets' => 10,
            'explode_paths' => [],
        ];
        $context = array_merge($defaults, $options, ['strategy' => $strategy]);

        $sheets = match ($strategy) {
            'flatten' => [$this->buildFlattenSheet($normalized, 'Root', $context)],
            'explode' => [$this->buildExplodeSheet($normalized, $context)],
            'multi_sheet' => $this->buildMultiSheet($normalized, $context),
            default => throw new InvalidArgumentException('Estratégia de exportação inválida.'),
        };

        $this->assertSheetLimit(count($sheets), (int) $context['max_sheets']);

        return [
            'strategy' => $strategy,
            'sheets' => $sheets,
        ];
    }

    private function buildFlattenSheet(mixed $payload, string $sheetName, array $options): array
    {
        $rows = [];

        if (is_array($payload) && array_is_list($payload)) {
            if ($this->isPrimitiveList($payload)) {
                foreach ($payload as $value) {
                    $rows[] = ['value' => $this->normalizeCellValue($value)];
                }
            } else {
                foreach ($payload as $item) {
                    $rows[] = $this->flattenRow($item, '', $options);
                }
            }
        } else {
            $rows[] = $this->flattenRow($payload, '', $options);
        }

        return $this->makeSheet($sheetName, $rows, [
            'kind' => 'root',
            'strategy' => 'flatten',
            'path' => null,
        ], $options);
    }

    private function buildExplodeSheet(mixed $payload, array $options): array
    {
        $explodePath = $options['explode_paths'][0] ?? null;
        $explicitExplodePath = is_string($explodePath) && $explodePath !== '';

        if (! $explicitExplodePath) {
            $candidatePaths = $this->projectionEstimator->discoverObjectArrayPaths($payload);
            $explodePath = $candidatePaths[0] ?? '';
        }

        $rows = $this->collectExplodedRows($payload, $this->segments((string) $explodePath), [], '', $options);

        if ($rows === []) {
            if ($explicitExplodePath) {
                throw new InvalidArgumentException('Não foi possível localizar o explode path informado no payload.');
            }

            if (is_array($payload) && array_is_list($payload)) {
                $rows = $this->collectTargetRows($payload, [], '', $options);
            } else {
                throw new InvalidArgumentException('Não foi possível determinar um array principal para explode.');
            }
        }

        $sheetName = $explodePath === '' ? 'Root' : $explodePath;

        return $this->makeSheet($sheetName, $rows, [
            'kind' => 'root',
            'strategy' => 'explode',
            'path' => $explodePath === '' ? null : $explodePath,
        ], $options);
    }

    private function buildMultiSheet(mixed $payload, array $options): array
    {
        $usedNames = [];
        $sheets = [];

        $rootSheet = $this->buildFlattenSheet($payload, 'Root', $options);
        $rootSheet['name'] = $this->sheetNameResolver->resolve($rootSheet['name'], $usedNames);
        $usedNames[] = $rootSheet['name'];
        $sheets[] = $rootSheet;

        $candidatePaths = $this->projectionEstimator->discoverObjectArrayPaths($payload);

        foreach ($candidatePaths as $candidatePath) {
            if (count($sheets) >= (int) $options['max_sheets']) {
                throw new InvalidArgumentException('A quantidade máxima de abas foi excedida.');
            }

            $rows = $this->collectExplodedRows($payload, $this->segments($candidatePath), [], '', $options);

            if ($rows === []) {
                continue;
            }

            $sheet = $this->makeSheet($candidatePath, $rows, [
                'kind' => 'derived',
                'strategy' => 'multi_sheet',
                'path' => $candidatePath,
            ], $options);
            $sheet['name'] = $this->sheetNameResolver->resolve($candidatePath, $usedNames);
            $usedNames[] = $sheet['name'];
            $sheets[] = $sheet;
        }

        return $sheets;
    }

    private function makeSheet(string $sheetName, array $rows, array $meta, array $options): array
    {
        [$headings, $normalizedRows] = $this->normalizeRows($rows);

        $this->assertColumnLimit(count($headings), (int) $options['max_columns']);
        $this->assertRowLimit(count($normalizedRows), (int) $options['max_rows_per_sheet']);

        return [
            'name' => $this->sheetNameResolver->resolve($sheetName),
            'headings' => $headings,
            'rows' => $normalizedRows,
            'meta' => array_merge($meta, [
                'row_count' => count($normalizedRows),
                'column_count' => count($headings),
            ]),
        ];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>}
     */
    private function normalizeRows(array $rows): array
    {
        $headings = [];

        foreach ($rows as $row) {
            foreach (array_keys($row) as $heading) {
                if (! in_array($heading, $headings, true)) {
                    $headings[] = $heading;
                }
            }
        }

        if ($headings === []) {
            $headings = ['value'];
        }

        $normalizedRows = [];

        foreach ($rows as $row) {
            $normalizedRow = [];

            foreach ($headings as $heading) {
                $normalizedRow[] = $row[$heading] ?? null;
            }

            $normalizedRows[] = $normalizedRow;
        }

        return [$headings, $normalizedRows];
    }

    private function flattenRow(mixed $value, string $prefix, array $options, int $depth = 0): array
    {
        $maxDepth = (int) $options['max_depth'];

        if ($depth >= $maxDepth) {
            return [$prefix === '' ? 'value' : $prefix => $this->encodeComplexValue($value)];
        }

        $value = $this->normalizeInputValue($value);

        if (! is_array($value)) {
            return [$prefix === '' ? 'value' : $prefix => $this->normalizeCellValue($value)];
        }

        if ($value === []) {
            return [$prefix === '' ? 'value' : $prefix => $this->encodeComplexValue($value)];
        }

        if (array_is_list($value)) {
            if ($this->isPrimitiveList($value)) {
                return [$prefix === '' ? 'value' : $prefix => $this->joinPrimitiveList($value, (string) $options['delimiter'])];
            }

            // Arrays de objetos ou listas mistas abaixo de um campo viram JSON string
            // para manter a projeção determinística e evitar explosão cartesiana.
            if ($prefix === '') {
                return ['value' => $this->encodeComplexValue($value)];
            }

            return [$prefix => $this->encodeComplexValue($value)];
        }

        $row = [];

        foreach ($value as $key => $child) {
            $childPath = $this->joinPath($prefix, (string) $key);

            foreach ($this->flattenRow($child, $childPath, $options, $depth + 1) as $column => $columnValue) {
                $row[$column] = $columnValue;
            }
        }

        return $row;
    }

    private function collectExplodedRows(
        mixed $current,
        array $segments,
        array $contextRow,
        string $currentPath,
        array $options,
    ): array {
        $value = $this->normalizeInputValue($current);

        if ($segments === []) {
            return $this->collectTargetRows($value, $contextRow, $currentPath, $options);
        }

        if (! is_array($value)) {
            return [];
        }

        if (array_is_list($value)) {
            $rows = [];

            foreach ($value as $item) {
                $itemContext = $this->contextFromArray($item, $currentPath, $segments[0] ?? null, $options);
                $rows = array_merge(
                    $rows,
                    $this->collectExplodedRows(
                        $item,
                        $segments,
                        array_merge($contextRow, $itemContext),
                        $currentPath,
                        $options,
                    ),
                );
            }

            return $rows;
        }

        $segment = array_shift($segments);

        if (! is_string($segment) || ! array_key_exists($segment, $value)) {
            return [];
        }

        $nextPath = $this->joinPath($currentPath, $segment);
        $nextContext = array_merge($contextRow, $this->contextFromArray($value, $currentPath, $segment, $options));

        return $this->collectExplodedRows($value[$segment], $segments, $nextContext, $nextPath, $options);
    }

    private function collectTargetRows(mixed $target, array $contextRow, string $targetPath, array $options): array
    {
        $value = $this->normalizeInputValue($target);

        if (! is_array($value) || ! array_is_list($value)) {
            return [];
        }

        $rows = [];

        foreach ($value as $item) {
            $row = $contextRow;

            if (is_array($item) && ! array_is_list($item)) {
                $row = array_merge($row, $this->flattenRow($item, $targetPath, $options));
            } else {
                $column = $targetPath === '' ? 'value' : $targetPath;
                $row[$column] = $this->normalizeCellValue($item);
            }

            $rows[] = $row;
        }

        return $rows;
    }

    private function contextFromArray(mixed $value, string $currentPath, ?string $excludedKey, array $options): array
    {
        $normalized = $this->normalizeInputValue($value);

        if (! is_array($normalized) || array_is_list($normalized)) {
            return [];
        }

        $row = [];

        foreach ($normalized as $key => $child) {
            if ($excludedKey !== null && $key === $excludedKey) {
                continue;
            }

            if ($this->shouldSkipContextField($child)) {
                continue;
            }

            foreach ($this->flattenRow($child, $this->joinPath($currentPath, (string) $key), $options) as $column => $columnValue) {
                $row[$column] = $columnValue;
            }
        }

        return $row;
    }

    private function normalizeCellValue(mixed $value): mixed
    {
        if (is_array($value) || is_object($value)) {
            return $this->excelValueSanitizer->sanitize($this->encodeComplexValue($value));
        }

        if ($value === null) {
            return null;
        }

        return $this->excelValueSanitizer->sanitize($value);
    }

    private function joinPrimitiveList(array $value, string $delimiter): string
    {
        $items = array_map(function (mixed $item): string {
            $normalized = $this->normalizeCellValue($item);

            return $normalized === null ? '' : (string) $normalized;
        }, $value);

        return implode($delimiter, $items);
    }

    private function encodeComplexValue(mixed $value): string
    {
        $encoded = json_encode($this->normalizeInputValue($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded === false ? '' : $encoded;
    }

    private function normalizeInputValue(mixed $value): mixed
    {
        if ($value instanceof \JsonSerializable) {
            $value = $value->jsonSerialize();
        }

        if ($value instanceof \stdClass) {
            $value = get_object_vars($value);
        }

        if (! is_array($value)) {
            return $value;
        }

        $normalized = [];

        foreach ($value as $key => $item) {
            $normalized[$key] = $this->normalizeInputValue($item);
        }

        return $normalized;
    }

    private function isPrimitiveList(array $value): bool
    {
        if ($value === [] || ! array_is_list($value)) {
            return false;
        }

        foreach ($value as $item) {
            if (is_array($item) || is_object($item)) {
                return false;
            }
        }

        return true;
    }

    private function shouldSkipContextField(mixed $value): bool
    {
        $normalized = $this->normalizeInputValue($value);

        if (! is_array($normalized) || ! array_is_list($normalized)) {
            return false;
        }

        return ! $this->isPrimitiveList($normalized);
    }

    private function segments(string $path): array
    {
        $normalized = trim(str_replace('[]', '', $path), '. ');

        if ($normalized === '') {
            return [];
        }

        return array_values(array_filter(explode('.', $normalized), static fn (string $segment): bool => $segment !== ''));
    }

    private function joinPath(string $path, string $segment): string
    {
        return $path === '' ? $segment : $path.'.'.$segment;
    }

    private function assertRowLimit(int $rows, int $maxRows): void
    {
        if ($rows > $maxRows) {
            throw new InvalidArgumentException('A quantidade máxima de linhas por aba foi excedida.');
        }
    }

    private function assertColumnLimit(int $columns, int $maxColumns): void
    {
        if ($columns > $maxColumns) {
            throw new InvalidArgumentException('A quantidade máxima de colunas por aba foi excedida.');
        }
    }

    private function assertSheetLimit(int $sheets, int $maxSheets): void
    {
        if ($sheets > $maxSheets) {
            throw new InvalidArgumentException('A quantidade máxima de abas foi excedida.');
        }
    }
}
