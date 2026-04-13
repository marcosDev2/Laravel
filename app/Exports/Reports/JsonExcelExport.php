<?php

namespace App\Exports\Reports;

use App\Exports\Reports\Sheets\ProjectionSheetExport;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class JsonExcelExport implements WithMultipleSheets
{
    /**
     * @param  array{
     *     sheets: array<int, array{
     *         name: string,
     *         headings: array<int, string>,
     *         rows: array<int, array<int, mixed>>
     *     }>
     * }  $projection
     */
    public function __construct(
        private readonly array $projection,
        private readonly array $document = [],
    ) {}

    public function sheets(): array
    {
        return array_map(
            fn (array $sheet): ProjectionSheetExport => new ProjectionSheetExport($sheet, $this->document),
            $this->projection['sheets'],
        );
    }
}
