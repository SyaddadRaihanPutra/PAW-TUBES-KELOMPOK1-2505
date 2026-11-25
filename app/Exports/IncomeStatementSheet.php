<?php

namespace App\Exports;

use App\Models\Setting;

class IncomeStatementSheet extends FinancialSheet
{
    public function __construct(Setting $setting, private array $d)
    {
        parent::__construct($setting);
    }

    public function title(): string
    {
        return 'Laba Bersih';
    }

    protected function subtitle(): string
    {
        return 'Periode '.tgl($this->d['start']).' s.d. '.tgl($this->d['end']);
    }

    protected function build(): void
    {
        $d = $this->d;
        $sales = $this->line('Penjualan', $d['sales'], 'C');
        $cogs = $this->line('(−) Harga Pokok Penjualan (HPP)', $d['cogs'], 'C');
        $gross = $this->line('Laba Kotor', "=C{$sales}-C{$cogs}", 'C', true);
        $this->topBorder("C{$gross}");
        $this->row++;

        $this->heading('(−) Beban operasional');
        $opRows = [];
        foreach ($d['operating_expenses'] as $e) {
            $opRows[] = $this->line($e['name'], $e['amount'], 'B', false, 1);
        }
        $opTotal = $this->line('Total beban operasional', $opRows ? '=SUM(B'.$opRows[0].':B'.end($opRows).')' : 0, 'C', true, 1);
        $loss = $this->line('(−) Kerugian persediaan', $d['inventory_loss'], 'C');

        $this->heading('(+) Pendapatan lain');
        $oiRows = [];
        foreach ($d['other_income'] as $e) {
            $oiRows[] = $this->line($e['name'], $e['amount'], 'B', false, 1);
        }
        $oiTotal = $this->line('Total pendapatan lain', $oiRows ? '=SUM(B'.$oiRows[0].':B'.end($oiRows).')' : 0, 'C', true, 1);

        $this->heading('(−) Beban lain');
        $oeRows = [];
        foreach ($d['other_expenses'] as $e) {
            $oeRows[] = $this->line($e['name'], $e['amount'], 'B', false, 1);
        }
        $oeTotal = $this->line('Total beban lain', $oeRows ? '=SUM(B'.$oeRows[0].':B'.end($oeRows).')' : 0, 'C', true, 1);

        $this->row++;
        $net = $this->line('LABA BERSIH', "=C{$gross}-C{$opTotal}-C{$loss}+C{$oiTotal}-C{$oeTotal}", 'C', true);
        $this->topBorder("A{$net}:C{$net}");
    }
}
