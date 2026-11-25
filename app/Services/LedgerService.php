<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CashTransaction;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Setting;
use App\Models\StockHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Perhitungan keuangan: saldo kas, piutang, persediaan, Laba Bersih, dan Neraca.
 * Semua angka berasal dari data transaksi, bukan input manual.
 */
class LedgerService
{
    public function cashBalance(?Carbon $asOf = null): float
    {
        $setting = Setting::current();
        $q = CashTransaction::query();
        if ($asOf) {
            $q->whereDate('date', '<=', $asOf);
        }
        $in = (clone $q)->where('type', 'in')->sum('amount');
        $out = (clone $q)->where('type', 'out')->sum('amount');

        return round((float) $setting->opening_cash + (float) $in - (float) $out, 2);
    }

    /** Penjualan yang belum Lunas dan belum dibatalkan pada tanggal tertentu. */
    public function receivables(?Carbon $asOf = null): float
    {
        $asOf ??= today();

        return round((float) Sale::where('status', '!=', Sale::DIBATALKAN)
            ->whereDate('sale_date', '<=', $asOf)
            ->where(fn ($q) => $q->whereNull('paid_at')->orWhereDate('paid_at', '>', $asOf))
            ->sum('total'), 2);
    }

    /** Nilai persediaan = Σ perubahan stok × harga pokok per unit pada riwayat stok. */
    public function inventoryValue(?Carbon $asOf = null): float
    {
        $q = StockHistory::query();
        if ($asOf) {
            $q->whereDate('date', '<=', $asOf);
        }

        return round((float) $q->sum(DB::raw('quantity_change * unit_cost')), 2);
    }

    public function incomeStatement(Carbon $start, Carbon $end): array
    {
        $saleIds = Sale::where('status', '!=', Sale::DIBATALKAN)
            ->whereDate('sale_date', '>=', $start)->whereDate('sale_date', '<=', $end)->pluck('id');

        $sales = (float) Sale::whereIn('id', $saleIds)->sum('total');
        $cogs = (float) SaleDetail::whereIn('sale_id', $saleIds)->sum(DB::raw('quantity * cost_price'));

        $cashByGroup = fn (string $group) => CashTransaction::query()
            ->join('cash_categories', 'cash_categories.id', '=', 'cash_transactions.cash_category_id')
            ->where('cash_categories.group', $group)
            ->whereDate('cash_transactions.date', '>=', $start)->whereDate('cash_transactions.date', '<=', $end)
            ->groupBy('cash_categories.name')
            ->orderBy('cash_categories.name')
            ->selectRaw('cash_categories.name as name, SUM(cash_transactions.amount) as amount')
            ->get()
            ->map(fn ($r) => ['name' => $r->name, 'amount' => round((float) $r->amount, 2)])
            ->all();

        $operating = $cashByGroup('operating_expense');
        $otherIncome = $cashByGroup('other_income');
        $otherExpense = $cashByGroup('other_expense');

        $inventoryLoss = -(float) StockHistory::where('type', 'adjustment')
            ->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)
            ->sum(DB::raw('quantity_change * unit_cost'));

        $sum = fn (array $rows) => round(array_sum(array_column($rows, 'amount')), 2);
        $gross = round($sales - $cogs, 2);
        $net = round($gross - $sum($operating) - $inventoryLoss + $sum($otherIncome) - $sum($otherExpense), 2);

        return [
            'start' => $start, 'end' => $end,
            'sales' => round($sales, 2),
            'cogs' => round($cogs, 2),
            'gross_profit' => $gross,
            'operating_expenses' => $operating,
            'total_operating_expenses' => $sum($operating),
            'inventory_loss' => round($inventoryLoss, 2),
            'other_income' => $otherIncome,
            'total_other_income' => $sum($otherIncome),
            'other_expenses' => $otherExpense,
            'total_other_expenses' => $sum($otherExpense),
            'net_income' => $net,
        ];
    }

    public function balanceSheet(Carbon $date): array
    {
        $setting = Setting::current();
        if (! $setting->booksStarted()) {
            throw new BusinessRuleException('Neraca belum dapat disusun karena pembukuan belum dimulai.');
        }
        $cash = $this->cashBalance($date);
        $receivable = $this->receivables($date);
        $inventory = $this->inventoryValue($date);
        $assets = round($cash + $receivable + $inventory, 2);

        $retained = $date->lt($setting->books_start_date)
            ? 0.0
            : $this->incomeStatement($setting->books_start_date->copy(), $date)['net_income'];
        $capital = round($setting->openingCapital(), 2);
        $liabilities = 0.0;
        $equity = round($capital + $retained, 2);
        $totalLe = round($liabilities + $equity, 2);

        return [
            'date' => $date,
            'cash' => $cash,
            'receivable' => $receivable,
            'inventory' => $inventory,
            'total_assets' => $assets,
            'liabilities' => $liabilities,
            'opening_capital' => $capital,
            'retained_earnings' => $retained,
            'total_equity' => $equity,
            'total_liabilities_equity' => $totalLe,
            'difference' => round($assets - $totalLe, 2),
            'balanced' => abs($assets - $totalLe) < 1,
        ];
    }

    public function periodCash(Carbon $start, Carbon $end): array
    {
        $q = CashTransaction::whereDate('date', '>=', $start)->whereDate('date', '<=', $end);

        return [
            'in' => round((float) (clone $q)->where('type', 'in')->sum('amount'), 2),
            'out' => round((float) (clone $q)->where('type', 'out')->sum('amount'), 2),
        ];
    }
}
