<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Data laporan stok dan penjualan, dipakai bersama oleh halaman web dan ekspor PDF/Excel. */
class ReportService
{
    public function stock(Request $request): array
    {
        $query = Product::with('category')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->category_id, fn ($q, $c) => $q->where('category_id', $c))
            ->whereStockStatus($request->stock_status);
        $rows = apply_sort($query, ['name' => 'name', 'stock' => 'stock', 'sell_price' => 'sell_price', 'cost_price' => 'cost_price'], 'name')->get();

        return [
            'rows' => $rows,
            'total_stock' => $rows->sum('stock'),
            'total_value' => $rows->sum(fn ($p) => $p->inventoryValue()),
            'low_count' => $rows->filter(fn ($p) => $p->stockStatus() !== 'aman')->count(),
        ];
    }

    public function sales(Request $request, Carbon $start, Carbon $end): array
    {
        $query = Sale::withSum('details', 'quantity')->with('details')
            ->whereDate('sale_date', '>=', $start)->whereDate('sale_date', '<=', $end)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->search, fn ($q, $s) => $q->where('invoice_no', 'like', "%{$s}%"));
        $rows = apply_sort($query, ['sale_date' => 'sale_date', 'total' => 'total', 'invoice_no' => 'invoice_no'], 'sale_date')->orderBy('id')->get();
        $valid = $rows->where('status', '!=', Sale::DIBATALKAN);
        $cost = $valid->sum(fn ($s) => $s->totalCost());

        return [
            'rows' => $rows,
            'count' => $valid->count(),
            'cancelled' => $rows->where('status', Sale::DIBATALKAN)->count(),
            'quantity' => (int) $valid->sum('details_sum_quantity'),
            'total' => (float) $valid->sum('total'),
            'paid' => (float) $valid->where('status', Sale::LUNAS)->sum('total'),
            'unpaid' => (float) $valid->where('status', Sale::BELUM_LUNAS)->sum('total'),
            'cost' => $cost,
            'gross_profit' => (float) $valid->sum('total') - $cost,
        ];
    }
}
