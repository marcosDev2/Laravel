<?php

namespace App\Exports\Reports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Str;

class ProjectionSheetExport implements FromArray, WithDrawings, WithEvents, WithStrictNullComparison, WithTitle
{
    private const BRAND_NAME = 'APROMS ASSOCIAÇÃO DOS POSTOS DE COMBUSTÍVEIS';

    private const BRAND_SUBNAME = 'RODOVIÁRIOS DE MATO GROSSO DO SUL';

    private const BRAND_FOOTER = 'CNPJ: 04.369.329/0001-85 · Rua Doutor Nelson de Araújo, 340, 1º andar - Jardim América - Dourados, MS';

    private const TABLE_START_ROW = 11;

    private const LOGO_LAST_ROW = 4;

    /**
     * @param  array{
     *     name: string,
     *     headings: array<int, string>,
     *     rows: array<int, array<int, mixed>>
     * }  $sheet
     */
    public function __construct(
        private readonly array $sheet,
        private readonly array $document = [],
    ) {}

    public function array(): array
    {
        $columnCount = max(1, count($this->sheet['headings']));

        return [
            $this->blankRow($columnCount),
            $this->headerRow($this->companyDisplayName(), $columnCount, $columnCount > 1 ? 2 : 1),
            $this->headerRow($this->companySecondaryLine(), $columnCount, $columnCount > 1 ? 2 : 1),
            $this->headerRow($this->companyAssociationLine(), $columnCount, $columnCount > 1 ? 2 : 1),
            $this->blankRow($columnCount),
            $this->headerRow(Str::upper((string) ($this->document['title'] ?? 'Documento dinâmico')), $columnCount),
            $this->headerRow('Emitido em '.($this->document['generated_at'] ?? now()->format('d/m/Y H:i:s')), $columnCount),
            $this->headerRow((string) ($this->document['subtitle'] ?? ''), $columnCount),
            $this->headerRow($this->highlightLine(), $columnCount),
            $this->blankRow($columnCount),
            $this->sheet['headings'],
            ...$this->sheet['rows'],
        ];
    }

    public function title(): string
    {
        return $this->sheet['name'];
    }

    public function drawings(): array
    {
        $logoPath = base_path('temp/logoAproms.png');

        if (! is_file($logoPath)) {
            return [];
        }

        $drawing = new Drawing();
        $drawing->setName('Logo APROMS');
        $drawing->setDescription('Logo APROMS');
        $drawing->setPath($logoPath);
        $drawing->setCoordinates('A1');
        $drawing->setHeight(52);
        $drawing->setOffsetX(8);
        $drawing->setOffsetY(10);

        return [$drawing];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $worksheet = $event->sheet->getDelegate();
                $lastColumn = Coordinate::stringFromColumnIndex(max(1, count($this->sheet['headings'])));
                $headingRange = sprintf('A%d:%s%d', self::TABLE_START_ROW, $lastColumn, self::TABLE_START_ROW);

                $this->applyHeaderLayout($worksheet, $lastColumn);

                $worksheet->getStyle($headingRange)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => '111827'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E5E7EB'],
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D1D5DB'],
                        ],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                $worksheet->freezePane('A'.(self::TABLE_START_ROW + 1));

                foreach ($this->sheet['headings'] as $index => $heading) {
                    $column = Coordinate::stringFromColumnIndex($index + 1);
                    $worksheet->getColumnDimension($column)->setWidth(
                        min(36, max(16, (float) strlen((string) $heading) * 1.15))
                    );
                }
            },
        ];
    }

    private function applyHeaderLayout(Worksheet $worksheet, string $lastColumn): void
    {
        if ($lastColumn !== 'A') {
            $worksheet->mergeCells(sprintf('A1:A%d', self::LOGO_LAST_ROW));
            $worksheet->mergeCells(sprintf('B2:%s2', $lastColumn));
            $worksheet->mergeCells(sprintf('B3:%s3', $lastColumn));
            $worksheet->mergeCells(sprintf('B4:%s4', $lastColumn));
        } else {
            $worksheet->mergeCells('A1:A1');
            $worksheet->mergeCells('A2:A2');
            $worksheet->mergeCells('A3:A3');
            $worksheet->mergeCells('A4:A4');
        }

        foreach ([6, 7, 8, 9] as $row) {
            $worksheet->mergeCells(sprintf('A%d:%s%d', $row, $lastColumn, $row));
        }

        $worksheet->getStyle(sprintf('%s2:%s4', $lastColumn !== 'A' ? 'B' : 'A', $lastColumn))->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => '111827'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);

        $worksheet->getStyle(sprintf('%s2:%s2', $lastColumn !== 'A' ? 'B' : 'A', $lastColumn))->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 15,
                'color' => ['rgb' => '111827'],
            ],
        ]);

        $worksheet->getStyle(sprintf('%s3:%s3', $lastColumn !== 'A' ? 'B' : 'A', $lastColumn))->applyFromArray([
            'font' => [
                'size' => 10,
                'color' => ['rgb' => '4B5563'],
            ],
        ]);

        $worksheet->getStyle(sprintf('%s4:%s4', $lastColumn !== 'A' ? 'B' : 'A', $lastColumn))->applyFromArray([
            'font' => [
                'bold' => false,
                'size' => 9,
                'color' => ['rgb' => '6B7280'],
            ],
        ]);

        $worksheet->getStyle(sprintf('A4:%s4', $lastColumn))->applyFromArray([
            'borders' => [
                'bottom' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '111827'],
                ],
            ],
        ]);

        $worksheet->getStyle(sprintf('A6:%s6', $lastColumn))->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 15,
                'color' => ['rgb' => '111827'],
            ],
        ]);

        $worksheet->getStyle(sprintf('A7:%s7', $lastColumn))->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => '111827'],
            ],
        ]);

        $worksheet->getStyle(sprintf('A8:%s8', $lastColumn))->applyFromArray([
            'font' => [
                'size' => 10,
                'color' => ['rgb' => '6B7280'],
            ],
            'alignment' => [
                'wrapText' => true,
            ],
        ]);

        $worksheet->getStyle(sprintf('A9:%s9', $lastColumn))->applyFromArray([
            'font' => [
                'size' => 9,
                'color' => ['rgb' => '374151'],
            ],
            'alignment' => [
                'wrapText' => true,
            ],
        ]);

        $worksheet->getRowDimension(1)->setRowHeight(24);
        $worksheet->getRowDimension(2)->setRowHeight(24);
        $worksheet->getRowDimension(3)->setRowHeight(18);
        $worksheet->getRowDimension(4)->setRowHeight(18);
        $worksheet->getRowDimension(6)->setRowHeight(24);
        $worksheet->getRowDimension(7)->setRowHeight(18);
        $worksheet->getRowDimension(8)->setRowHeight(18);
        $worksheet->getRowDimension(9)->setRowHeight(28);
    }

    private function companyDisplayName(): string
    {
        $companyName = $this->resolveContextText(
            data_get($this->document, 'context.company_name', ''),
            ['razao_social', 'razao_social_posto', 'nome', 'nome_posto'],
        );

        if ($companyName !== '') {
            return Str::upper($companyName);
        }

        return self::BRAND_NAME;
    }

    private function companySecondaryLine(): string
    {
        $secondaryLine = $this->resolveContextText(data_get($this->document, 'context.secondary_line', ''));

        if ($secondaryLine !== '') {
            return $secondaryLine;
        }

        return self::BRAND_SUBNAME;
    }

    private function companyAssociationLine(): string
    {
        return self::BRAND_NAME.' '.self::BRAND_SUBNAME.' · '.self::BRAND_FOOTER;
    }

    private function highlightLine(): string
    {
        $highlights = data_get($this->document, 'context.highlights', []);

        if (! is_array($highlights) || $highlights === []) {
            return '';
        }

        $parts = [];

        foreach ($highlights as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            $value = $this->formatHighlightValue($item['value'] ?? null);

            if ($label === '' || $value === '') {
                continue;
            }

            $parts[] = sprintf('%s: %s', $label, $value);
        }

        return implode('  |  ', $parts);
    }

    private function headerRow(string $value, int $columnCount, int $startColumn = 1): array
    {
        $row = $this->blankRow($columnCount);
        $row[max(0, $startColumn - 1)] = $value;

        return $row;
    }

    private function blankRow(int $columnCount): array
    {
        return array_fill(0, $columnCount, '');
    }

    private function formatHighlightValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'Sim' : 'Não';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return number_format($value, 2, ',', '.');
        }

        if (! is_string($value)) {
            return (string) $value;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) === 1) {
            [$year, $month, $day] = explode('-', $trimmed);

            return sprintf('%s/%s/%s', $day, $month, $year);
        }

        return $trimmed;
    }

    /**
     * @param  array<int, string>  $preferredKeys
     */
    private function resolveContextText(mixed $value, array $preferredKeys = []): string
    {
        if (is_string($value) || is_numeric($value)) {
            return trim((string) $value);
        }

        if (! is_array($value)) {
            return '';
        }

        foreach ($preferredKeys as $key) {
            $candidate = $value[$key] ?? null;

            if (is_string($candidate) || is_numeric($candidate)) {
                $candidate = trim((string) $candidate);

                if ($candidate !== '') {
                    return $candidate;
                }
            }
        }

        foreach ($value as $candidate) {
            $resolved = $this->resolveContextText($candidate, $preferredKeys);

            if ($resolved !== '') {
                return $resolved;
            }
        }

        return '';
    }
}
