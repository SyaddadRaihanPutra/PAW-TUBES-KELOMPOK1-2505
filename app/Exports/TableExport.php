<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Ekspor tabel generik (laporan stok, penjualan, analitik) dengan kop toko, judul, periode,
 * format Rupiah, dan baris total bercetak tebal.
 */
class TableExport implements WithEvents, WithTitle
{
    public const RUPIAH = '"Rp" #,##0;-"Rp" #,##0';

    public function __construct(private array $meta, private array $sections)
    {
    }

    public function title(): string
    {
        return mb_substr($this->meta['title'], 0, 31);
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet->getDelegate();
            $maxCols = max(array_map(fn ($s) => count($s['headings']), $this->sections));
            $lastCol = Coordinate::stringFromColumnIndex($maxCols);

            $store = $this->meta['store'];
            $sheet->setCellValue('A1', $store->store_name);
            $sheet->setCellValue('A2', (string) $store->address);
            $sheet->setCellValue('A3', $this->meta['title']);
            $sheet->setCellValue('A4', $this->meta['period'].' — dicetak '.now()->format('d/m/Y H:i'));
            foreach ([1, 2, 3, 4] as $r) {
                $sheet->mergeCells("A{$r}:{$lastCol}{$r}");
            }
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(12);

            $row = 6;
            foreach ($this->sections as $section) {
                if (! empty($section['title'])) {
                    $sheet->setCellValue("A{$row}", $section['title']);
                    $sheet->getStyle("A{$row}")->getFont()->setBold(true);
                    $row++;
                }
                $cols = count($section['headings']);
                $endCol = Coordinate::stringFromColumnIndex($cols);
                $sheet->fromArray($section['headings'], null, "A{$row}");
                $sheet->getStyle("A{$row}:{$endCol}{$row}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '7B1E1E']],
                ]);
                $first = $row;
                $row++;
                $dataStart = $row;
                foreach ($section['rows'] as $r) {
                    $sheet->fromArray(array_values($r), null, "A{$row}", true);
                    $row++;
                }
                $dataEnd = $row - 1;
                if (! empty($section['footer'])) {
                    // Total dihitung dengan formula SUM agar dapat diverifikasi di Excel.
                    foreach (array_values($section['footer']) as $i => $value) {
                        $col = Coordinate::stringFromColumnIndex($i + 1);
                        if (is_numeric($value) && $dataEnd >= $dataStart && ! empty($section['exclude'])) {
                            [$exIdx, $exValue] = $section['exclude'];
                            $exCol = Coordinate::stringFromColumnIndex($exIdx + 1);
                            $sheet->setCellValue("{$col}{$row}", "=SUMIF({$exCol}{$dataStart}:{$exCol}{$dataEnd},\"<>{$exValue}\",{$col}{$dataStart}:{$col}{$dataEnd})");
                        } elseif (is_numeric($value) && $dataEnd >= $dataStart) {
                            $sheet->setCellValue("{$col}{$row}", "=SUM({$col}{$dataStart}:{$col}{$dataEnd})");
                        } else {
                            $sheet->setCellValue("{$col}{$row}", $value);
                        }
                    }
                    $sheet->getStyle("A{$row}:{$endCol}{$row}")->getFont()->setBold(true);
                    $row++;
                }
                foreach ($section['money'] as $idx) {
                    $col = Coordinate::stringFromColumnIndex($idx + 1);
                    $sheet->getStyle("{$col}{$dataStart}:{$col}".max($dataStart, $row - 1))->getNumberFormat()->setFormatCode(self::RUPIAH);
                }
                $sheet->getStyle("A{$first}:{$endCol}".($row - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                $row += 2;
            }

            for ($i = 1; $i <= $maxCols; $i++) {
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
            }
        }];
    }
}
