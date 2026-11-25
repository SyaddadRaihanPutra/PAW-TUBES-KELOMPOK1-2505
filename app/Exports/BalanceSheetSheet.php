<?php

namespace App\Exports;

use App\Models\Setting;

class BalanceSheetSheet extends FinancialSheet
{
    public function __construct(Setting $setting, private array $d)
    {
        parent::__construct($setting);
    }

    public function title(): string
    {
        return 'Neraca';
    }

    protected function subtitle(): string
    {
        return 'Per '.tgl($this->d['date']);
    }

    protected function build(): void
    {
        $d = $this->d;
        $this->heading('ASET');
        $this->heading('Aset Lancar');
        $cash = $this->line('Kas', $d['cash'], 'B', false, 1);
        $rec = $this->line('Piutang usaha', $d['receivable'], 'B', false, 1);
        $inv = $this->line('Persediaan', $d['inventory'], 'B', false, 1);
        $assets = $this->line('Total Aset', "=SUM(B{$cash}:B{$inv})", 'C', true);
        $this->topBorder("C{$assets}");
        $this->row++;

        $this->heading('KEWAJIBAN');
        $liab = $this->line('Kewajiban', $d['liabilities'], 'C', false, 1);
        $this->row++;

        $this->heading('EKUITAS');
        $cap = $this->line('Modal awal', $d['opening_capital'], 'B', false, 1);
        $ret = $this->line('Laba ditahan', $d['retained_earnings'], 'B', false, 1);
        $eq = $this->line('Total Ekuitas', "=B{$cap}+B{$ret}", 'C', true, 1);
        $this->row++;

        $tle = $this->line('Total Kewajiban + Ekuitas', "=C{$liab}+C{$eq}", 'C', true);
        $this->topBorder("A{$tle}:C{$tle}");
        $this->row++;
        $check = $this->line('Selisih: Total Aset − (Total Kewajiban + Ekuitas)', "=C{$assets}-C{$tle}", 'C', true);
        $this->sheet->setCellValue("A".($check + 1), $d['balanced'] ? 'Neraca seimbang.' : 'PERINGATAN: Neraca tidak seimbang, periksa data transaksi.');
        $this->row = $check + 2;
    }
}
