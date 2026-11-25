<?php

namespace App\Exports;

use App\Models\Setting;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Satu workbook berisi dua sheet: Laba Bersih (periode) dan Neraca (per tanggal akhir periode). */
class FinancialReportExport implements WithMultipleSheets
{
    public function __construct(private Setting $setting, private array $income, private array $balance)
    {
    }

    public function sheets(): array
    {
        return [
            new IncomeStatementSheet($this->setting, $this->income),
            new BalanceSheetSheet($this->setting, $this->balance),
        ];
    }
}
