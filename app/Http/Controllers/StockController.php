<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdjustmentRequest;
use App\Http\Requests\RestockRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockHistory;
use App\Services\StockService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    public function index(Request $request)
    {
        $query = Product::with('category')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->category_id, fn ($q, $c) => $q->where('category_id', $c))
            ->whereStockStatus($request->stock_status);
        $products = apply_sort($query, ['name' => 'name', 'stock' => 'stock', 'cost_price' => 'cost_price', 'created_at' => 'created_at'], '-created_at')
            ->orderBy('id', 'desc')
            ->paginate(15)->withQueryString();

        return view('stock.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'lowCount' => Product::whereStockStatus('rendah')->count(),
        ]);
    }

    public function restockForm(Product $product)
    {
        return $this->formResponse('stock.restock', compact('product'), 'Restock: '.$product->name, 'Stok barang');
    }

    public function restock(RestockRequest $request, Product $product)
    {
        $p = $this->stock->restock($product, (int) $request->quantity, (float) $request->unit_price, $request->date, $request->user(), $request->note);

        return $this->successResponse($request, route('stock.index'), "Restock {$p->name} berhasil. Stok sekarang {$p->stock}, HPP rata-rata ".rupiah($p->cost_price).'.');
    }

    public function adjustForm(Product $product)
    {
        return $this->formResponse('stock.adjust', compact('product'), 'Penyesuaian stok: '.$product->name, 'Stok barang');
    }

    public function adjust(AdjustmentRequest $request, Product $product)
    {
        $reason = $request->reason_type.': '.$request->reason;
        $p = $this->stock->adjust($product, (int) $request->quantity, $reason, $request->date, $request->user());

        return $this->successResponse($request, route('stock.index'), "Penyesuaian stok {$p->name} tersimpan. Stok sekarang {$p->stock}.");
    }

    public function history(Request $request)
    {
        $request->validate(['start' => ['nullable', 'date'], 'end' => ['nullable', 'date', 'after_or_equal:start']]);
        $query = StockHistory::with(['product', 'user'])
            ->when($request->search, fn ($q, $s) => $q->whereHas('product', fn ($p) => $p->withTrashed()->where('name', 'like', "%{$s}%")))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->start, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($request->end, fn ($q, $d) => $q->whereDate('date', '<=', $d));
        $histories = apply_sort($query, ['date' => 'date', 'created_at' => 'id'], '-created_at')
            ->paginate(20)->withQueryString();

        return view('stock.history', compact('histories'));
    }
}
