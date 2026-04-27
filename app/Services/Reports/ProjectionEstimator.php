<?php

namespace App\Services\Reports;

use Illuminate\Container\Container;

class ProjectionEstimator
{
    public const ASYNC_PAYLOAD_THRESHOLD_BYTES = 524288;

    public const ASYNC_ROW_THRESHOLD = 10000;

    public const ASYNC_CELL_THRESHOLD = 250000;

    /**
     * @return array{
     *     payload_size_bytes: int,
     *     estimated_rows: int,
     *     estimated_columns: int,
     *     estimated_cells: int,
     *     estimated_sheets: int,
     *     candidate_paths: array<int, string>,
     *     recommended_strategy: string,
     *     selected_strategy: string,
     *     should_queue: bool
     * }
     */
    public function estimate(mixed $payload, array $options = []): array
    {
        $normalized = $this->normalizeInputValue($payload);
        $candidatePaths = $this->discoverObjectArrayPaths($normalized);
        $recommendedStrategy = $this->recommendStrategy($normalized, $candidatePaths);
        $selectedStrategy = $this->selectedStrategy($options, $recommendedStrategy);
        $estimatedRows = $this->estimateRows($normalized, $candidatePaths, $options);
        $estimatedColumns = $this->estimateColumns($normalized, $options, $selectedStrategy);
        $estimatedSheets = $this->estimateSheets($selectedStrategy, $candidatePaths, $options);
        $estimatedCells = max(1, $estimatedRows) * max(1, $estimatedColumns);
        $payloadSize = $this->payloadSizeInBytes($normalized);

        $payloadThreshold = $this->configuredInt('reports.dynamic_excel.async.payload_threshold_bytes', self::ASYNC_PAYLOAD_THRESHOLD_BYTES);
        $rowThreshold = $this->configuredInt('reports.dynamic_excel.async.row_threshold', self::ASYNC_ROW_THRESHOLD);
        $cellThreshold = $this->configuredInt('reports.dynamic_excel.async.cell_threshold', self::ASYNC_CELL_THRESHOLD);
        $sheetThreshold = $this->configuredInt('reports.dynamic_excel.async.sheet_threshold', 3);

        return [
            'payload_size_bytes' => $payloadSize,
            'estimated_rows' => $estimatedRows,
            'estimated_columns' => $estimatedColumns,
            'estimated_cells' => $estimatedCells,
            'estimated_sheets' => $estimatedSheets,
            'candidate_paths' => $candidatePaths,
            'recommended_strategy' => $recommendedStrategy,
            'selected_strategy' => $selectedStrategy,
            'should_queue' => $payloadSize > $payloadThreshold
                || $estimatedRows > $rowThreshold
                || $estimatedCells > $cellThreshold
                || $estimatedSheets > $sheetThreshold,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function discoverObjectArrayPaths(mixed $payload, string $path = ''): array
    {
        $value = $this->normalizeInputValue($payload);
        $paths = [];

        if (! is_array($value)) {
            return $paths;
        }

        if ($this->isTableableObjectArray($value) && $path !== '') {
            $paths[] = $path;
        }

        if ($this->isAssociativeArray($value)) {
            foreach ($value as $key => $child) {
                $paths = array_merge(
                    $paths,
                    $this->discoverObjectArrayPaths($child, $this->joinPath($path, (string) $key)),
                );
            }

            return array_values(array_unique($paths));
        }

        foreach ($value as $item) {
            $paths = array_merge($paths, $this->discoverObjectArrayPaths($item, $path));
        }

        return array_values(array_unique($paths));
    }

    public function recommendStrategy(mixed $payload, array $candidatePaths = []): string
    {
        $value = $this->normalizeInputValue($payload);

        if (is_array($value) && array_is_list($value)) {
            if ($this->isTableableObjectArray($value)) {
                return 'explode';
            }

            return 'flatten';
        }

        if (count($candidatePaths) > 1) {
            return 'multi_sheet';
        }

        if (count($candidatePaths) === 1) {
            return 'explode';
        }

        return 'flatten';
    }

    private function estimateRows(mixed $payload, array $candidatePaths, array $options): int
    {
        $explodePath = $options['explode_paths'][0] ?? null;

        if (is_string($explodePath) && $explodePath !== '') {
            return max(1, $this->countRowsForPath($payload, $explodePath));
        }

        $value = $this->normalizeInputValue($payload);

        if (is_array($value) && array_is_list($value)) {
            return max(1, count($value));
        }

        $rows = 1;

        foreach ($candidatePaths as $candidatePath) {
            $rows = max($rows, $this->countRowsForPath($value, $candidatePath));
        }

        return $rows;
    }

    private function estimateColumns(mixed $payload, array $options, string $selectedStrategy): int
    {
        $maxColumns = (int) ($options['max_columns'] ?? 500);
        $count = $selectedStrategy === 'flatten'
            ? $this->countColumnCandidates($this->normalizeInputValue($payload), '', 0, (int) ($options['max_depth'] ?? 10))
            : count($this->collectColumnCandidates($this->normalizeInputValue($payload), '', 0, (int) ($options['max_depth'] ?? 10)));

        return max(1, min($count, $maxColumns));
    }

    private function estimateSheets(string $strategy, array $candidatePaths, array $options): int
    {
        $maxSheets = (int) ($options['max_sheets'] ?? 10);

        if ($strategy !== 'multi_sheet') {
            return 1;
        }

        return min(1 + count($candidatePaths), $maxSheets);
    }

    private function countColumnCandidates(mixed $value, string $path, int $depth, int $maxDepth): int
    {
        if ($depth >= $maxDepth) {
            return 1;
        }

        if (! is_array($value)) {
            return 1;
        }

        if (array_is_list($value)) {
            if ($this->isPrimitiveList($value)) {
                return 1;
            }

            if ($this->isTableableObjectArray($value)) {
                $columns = [];

                foreach ($value as $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    foreach (array_keys($item) as $key) {
                        $columns[(string) $key] = true;
                    }
                }

                return max(1, count($columns));
            }

            return 1;
        }

        $count = 0;

        foreach ($value as $key => $child) {
            $count += $this->countColumnCandidates($child, $this->joinPath($path, (string) $key), $depth + 1, $maxDepth);
        }

        return max(1, $count);
    }

    /**
     * @return array<int, string>
     */
    private function collectColumnCandidates(mixed $value, string $path, int $depth, int $maxDepth): array
    {
        if ($depth >= $maxDepth) {
            return [$path === '' ? 'value' : $path];
        }

        if (! is_array($value)) {
            return [$path === '' ? 'value' : $path];
        }

        if ($value === []) {
            return [$path === '' ? 'value' : $path];
        }

        if (array_is_list($value)) {
            if ($this->isPrimitiveList($value)) {
                return [$path === '' ? 'value' : $path];
            }

            if (! $this->isTableableObjectArray($value)) {
                return [$path === '' ? 'value' : $path];
            }

            $columns = [];

            foreach ($value as $item) {
                foreach ($this->collectColumnCandidates($item, $path, $depth + 1, $maxDepth) as $column) {
                    $columns[$column] = true;
                }
            }

            return array_keys($columns);
        }

        $columns = [];

        foreach ($value as $key => $child) {
            foreach ($this->collectColumnCandidates($child, $this->joinPath($path, (string) $key), $depth + 1, $maxDepth) as $column) {
                $columns[$column] = true;
            }
        }

        return $columns === [] ? [$path === '' ? 'value' : $path] : array_keys($columns);
    }

    private function countRowsForPath(mixed $payload, string $path): int
    {
        $segments = $this->segments($path);

        if ($segments === []) {
            $value = $this->normalizeInputValue($payload);

            return is_array($value) && array_is_list($value) ? count($value) : 1;
        }

        return $this->countRowsForSegments($this->normalizeInputValue($payload), $segments);
    }

    private function countRowsForSegments(mixed $current, array $segments): int
    {
        if ($segments === []) {
            return is_array($current) && array_is_list($current) ? count($current) : 0;
        }

        if (! is_array($current)) {
            return 0;
        }

        if (array_is_list($current)) {
            $rows = 0;

            foreach ($current as $item) {
                $rows += $this->countRowsForSegments($item, $segments);
            }

            return $rows;
        }

        $segment = array_shift($segments);

        if (! array_key_exists($segment, $current)) {
            return 0;
        }

        return $this->countRowsForSegments($current[$segment], $segments);
    }

    private function payloadSizeInBytes(mixed $payload): int
    {
        if (is_string($payload)) {
            return strlen($payload);
        }

        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded === false ? 0 : strlen($encoded);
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

    private function isAssociativeArray(array $value): bool
    {
        return ! array_is_list($value);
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

    private function isTableableObjectArray(array $value): bool
    {
        if ($value === [] || ! array_is_list($value)) {
            return false;
        }

        foreach ($value as $item) {
            if (! is_array($item) || ! $this->isAssociativeArray($item)) {
                return false;
            }
        }

        return true;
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

    private function selectedStrategy(array $options, string $recommendedStrategy): string
    {
        $requestedStrategy = $options['strategy'] ?? 'auto';

        if (! is_string($requestedStrategy) || $requestedStrategy === '' || $requestedStrategy === 'auto') {
            return $recommendedStrategy;
        }

        return $requestedStrategy;
    }

    private function configuredInt(string $key, int $default): int
    {
        $container = class_exists(Container::class) ? Container::getInstance() : null;

        if (! $container instanceof Container || ! $container->bound('config')) {
            return $default;
        }

        return (int) $container->make('config')->get($key, $default);
    }
}
