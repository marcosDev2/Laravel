<?php

namespace App\Exports\Reports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;

class ProjectionSheetExport implements FromArray, WithHeadings, WithStrictNullComparison, WithTitle
{
    /**
     * @param  array{
     *     name: string,
     *     headings: array<int, string>,
     *     rows: array<int, array<int, mixed>>
     * }  $sheet
     */
    public function __construct(
        private readonly array $sheet,
    ) {}

    public function array(): array
    {
        return $this->sheet['rows'];
    }

    public function headings(): array
    {
        return $this->sheet['headings'];
    }

    public function title(): string
    {
        return $this->sheet['name'];
    }
}
