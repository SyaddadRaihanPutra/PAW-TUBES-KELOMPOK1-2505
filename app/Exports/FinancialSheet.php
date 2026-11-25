<?php

namespace App\Exports;

use App\Models\Setting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Dasar sheet laporan keuangan: kop, format Rupiah, dan penulisan baris bertingkat. */
abstract class FinancialSheet implements WithEvents, WithTitle
{
    protected Worksheet $sheet;

    protected int $row = 1;

    public function __construct(protected Setting $setting)
    {
    }

    abstract protected function subtitle(): string;

    abstract protected function build(): void;

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $this->sheet = $event->sheet->getDelegate();
            $this->sheet->setCellValue('A1', $this->setting->store_name);
            $this->sheet->setCellValue('A2', (string) $this->setting->address);
            $this->sheet->setCellValue('A3', $this->title());
            $this->sheet->setCellValue('A4', $this->subtitle());
            $this->sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $this->sheet->getStyle('A3')->getFont()->setBold(true)->setSize(12);
            $this->row = 6;
            $this->build();
            $this->sheet->setCellValue('A'.($this->row + 1), 'Dicetak '.now()->format('d/m/Y H:i'));
            $this->sheet->getStyle('A'.($this->row + 1))->getFont()->setItalic(true)->setSize(9);
            $this->sheet->getColumnDimension('A')->setWidth(48);
            $this->sheet->getColumnDimension('B')->setWidth(22);
            $this->sheet->getColumnDimension('C')->setWidth(22);
        }];
    }

    /** Tulis satu baris; $value boleh angka atau formula (diawali "="). Mengembalikan nomor baris. */
    protected function line(string $label, $value = null, string $col = 'B', bool $bold = false, int $indent = 0): int
    {
        $r = $this->row++;
        $this->sheet->setCellValue("A{$r}", $label);
        if ($indent) {
            $this->sheet->getStyle("A{$r}")->getAlignment()->setIndent($indent);
        }
        if ($value !== null) {
            $this->sheet->setCellValue("{$col}{$r}", $value);
            $this->sheet->getStyle("{$col}{$r}")->getNumberFormat()->setFormatCode(TableExport::RUPIAH);
        }
        if ($bold) {
            $this->sheet->getStyle("A{$r}:C{$r}")->getFont()->setBold(true);
        }

        return $r;
    }

    protected function heading(string $label): void
    {
        $r = $this->row++;
        $this->sheet->setCellValue("A{$r}", $label);
        $this->sheet->getStyle("A{$r}")->getFont()->setBold(true);
    }

    protected function topBorder(string $range): void
    {
        $this->sheet->getStyle($range)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
    }
}
