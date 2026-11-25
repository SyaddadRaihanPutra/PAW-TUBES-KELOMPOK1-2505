<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockHistory;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\LedgerService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, LedgerService $ledger, AnalyticsService $analytics)
    {
        $user = $request->user();
        $setting = Setting::current();
        $monthStart = today()->startOfMonth();
        $today = today();
        $validSales = fn () => Sale::where('status', '!=', Sale::DIBATALKAN);
        $lowStock = fn () => Product::with('category')->whereStockStatus('rendah')->orderBy('stock')->limit(8)->get();

        $data = ['setting' => $setting, 'role' => $user->roleName()];

        switch ($user->roleName()) {
            case 'admin':
                $data += [
                    'totalProducts' => Product::count(),
                    'totalStock' => (int) Product::sum('stock'),
                    'monthTransactions' => $validSales()->whereDate('sale_date', '>=', $monthStart)->count(),
                    'monthSales' => (float) $validSales()->whereDate('sale_date', '>=', $monthStart)->sum('total'),
                    'cashBalance' => $ledger->cashBalance(),
                    'monthNetIncome' => $setting->booksStarted() ? $ledger->incomeStatement($monthStart->copy()->max($setting->books_start_date), $today)['net_income'] : 0,
                    'lowStock' => $lowStock(),
                    'activeUsers' => User::where('is_active', true)->count(),
                ];
                break;
            case 'keuangan':
                $cash = $ledger->periodCash($monthStart, $today);
                $data += [
                    'todaySales' => (float) $validSales()->whereDate('sale_date', $today)->sum('total'),
                    'monthSales' => (float) $validSales()->whereDate('sale_date', '>=', $monthStart)->sum('total'),
                    'cashBalance' => $ledger->cashBalance(),
                    'receivables' => $ledger->receivables(),
                    'monthIn' => $cash['in'],
                    'monthOut' => $cash['out'],
                    'latestSales' => Sale::with('user')->latest('id')->limit(8)->get(),
                ];
                break;
            case 'gudang':
                $data += [
                    'totalProducts' => Product::count(),
                    'totalStock' => (int) Product::sum('stock'),
                    'inventoryValue' => (float) Product::get()->sum(fn ($p) => $p->inventoryValue()),
                    'lowStock' => $lowStock(),
                    'latestHistories' => StockHistory::with('product', 'user')->latest('id')->limit(8)->get(),
                ];
                break;
            default: // marketing
                $data += [
                    'summary' => $analytics->summary($monthStart, $today),
                    'trend' => $analytics->trend($monthStart, $today, 'day'),
                    'topProducts' => $analytics->topProducts($monthStart, $today, 5),
                    'byCategory' => $analytics->byCategory($monthStart, $today),
                ];
        }

        return view('dashboard.index', $data);
    }
}
