<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/** Analitik penjualan untuk Marketing: hanya omzet dan kuantitas, tanpa HPP/laba. */
class AnalyticsService
{
    private function validSales(Carbon $start, Carbon $end)
    {
        return Sale::where('status', '!=', Sale::DIBATALKAN)
            ->whereDate('sale_date', '>=', $start)->whereDate('sale_date', '<=', $end);
    }

    public function summary(Carbon $start, Carbon $end): array
    {
        $calc = function (Carbon $s, Carbon $e) {
            $q = $this->validSales($s, $e);
            $total = (float) (clone $q)->sum('total');
            $count = (clone $q)->count();

            return ['total' => $total, 'count' => $count, 'average' => $count ? round($total / $count, 2) : 0];
        };
        $current = $calc($start, $end);
        $days = $start->diffInDays($end) + 1;
        $prevEnd = $start->copy()->subDay();
        $prevStart = $prevEnd->copy()->subDays($days - 1);
        $previous = $calc($prevStart, $prevEnd);

        $pct = fn ($now, $before) => $before > 0 ? round(($now - $before) / $before * 100, 1) : null;

        return $current + [
            'previous' => $previous,
            'previous_start' => $prevStart,
            'previous_end' => $prevEnd,
            'change_total' => $pct($current['total'], $previous['total']),
            'change_count' => $pct($current['count'], $previous['count']),
            'change_average' => $pct($current['average'], $previous['average']),
        ];
    }

    /** @return array{labels: array, values: array, interval: string} */
    public function trend(Carbon $start, Carbon $end, ?string $interval = null): array
    {
        $interval ??= $start->diffInDays($end) > 62 ? 'month' : 'day';
        $sales = $this->validSales($start, $end)->get(['sale_date', 'total']);
        $fmt = $interval === 'month' ? 'Y-m' : 'Y-m-d';
        $grouped = $sales->groupBy(fn ($s) => $s->sale_date->format($fmt))->map(fn ($g) => (float) $g->sum('total'));

        $labels = [];
        $values = [];
        $period = $interval === 'month'
            ? CarbonPeriod::create($start->copy()->startOfMonth(), '1 month', $end->copy()->startOfMonth())
            : CarbonPeriod::create($start, '1 day', $end);
        foreach ($period as $d) {
            $key = $d->format($fmt);
            $labels[] = $interval === 'month' ? $d->translatedFormat('M Y') : $d->format('d/m');
            $values[] = $grouped[$key] ?? 0;
        }

        return compact('labels', 'values', 'interval');
    }

    public function topProducts(Carbon $start, Carbon $end, int $limit = 10, string $sort = 'quantity', ?string $search = null): Collection
    {
        $sort = in_array($sort, ['quantity', 'revenue'], true) ? $sort : 'quantity';

        return SaleDetail::query()
            ->join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->join('products', 'products.id', '=', 'sale_details.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->where('sales.status', '!=', Sale::DIBATALKAN)
            ->whereDate('sales.sale_date', '>=', $start)->whereDate('sales.sale_date', '<=', $end)
            ->when($search, fn ($q) => $q->where('products.name', 'like', "%{$search}%"))
            ->groupBy('products.id', 'products.name', 'categories.name')
            ->selectRaw('products.id, products.name, categories.name as category, SUM(sale_details.quantity) as quantity, SUM(sale_details.subtotal) as revenue')
            ->orderByDesc($sort)
            ->limit($limit)
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'category' => $r->category, 'quantity' => (int) $r->quantity, 'revenue' => (float) $r->revenue]);
    }

    public function byCategory(Carbon $start, Carbon $end): Collection
    {
        return SaleDetail::query()
            ->join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->join('products', 'products.id', '=', 'sale_details.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->where('sales.status', '!=', Sale::DIBATALKAN)
            ->whereDate('sales.sale_date', '>=', $start)->whereDate('sales.sale_date', '<=', $end)
            ->groupBy('categories.name')
            ->selectRaw('categories.name as category, SUM(sale_details.quantity) as quantity, SUM(sale_details.subtotal) as revenue')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($r) => ['category' => $r->category, 'quantity' => (int) $r->quantity, 'revenue' => (float) $r->revenue]);
    }

    public function slowMoving(Carbon $start, Carbon $end, ?string $search = null): Collection
    {
        $soldIds = SaleDetail::query()
            ->join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->where('sales.status', '!=', Sale::DIBATALKAN)
            ->whereDate('sales.sale_date', '>=', $start)->whereDate('sales.sale_date', '<=', $end)
            ->distinct()->pluck('sale_details.product_id');

        return Product::with('category')
            ->whereNotIn('id', $soldIds)
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get();
    }
}
