<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleRequest;
use App\Http\Requests\SaleStatusRequest;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\SaleService;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function __construct(private SaleService $sales)
    {
    }

    public function index(Request $request)
    {
        $request->validate(['start' => ['nullable', 'date'], 'end' => ['nullable', 'date', 'after_or_equal:start']]);
        $query = Sale::with('user')->withSum('details', 'quantity')
            ->when($request->search, fn ($q, $s) => $q->where('invoice_no', 'like', "%{$s}%"))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->start, fn ($q, $d) => $q->whereDate('sale_date', '>=', $d))
            ->when($request->end, fn ($q, $d) => $q->whereDate('sale_date', '<=', $d));
        $sales = apply_sort($query, ['sale_date' => 'sale_date', 'total' => 'total', 'invoice_no' => 'invoice_no'], '-sale_date')
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('sales.index', compact('sales'));
    }

    public function create()
    {
        return $this->formResponse('sales.create', [
            'products' => Product::with('category')->where('stock', '>', 0)->orderBy('name')->get(),
            'booksStarted' => Setting::current()->booksStarted(),
        ], 'Transaksi penjualan baru', 'Transaksi');
    }

    public function store(SaleRequest $request)
    {
        $sale = $this->sales->create($request->validated('items'), $request->status, $request->sale_date, $request->note, $request->user());

        return $this->successResponse($request, route('sales.show', $sale), "Transaksi {$sale->invoice_no} berhasil disimpan.");
    }

    public function show(Sale $sale)
    {
        $sale->load('details.product', 'user');

        return view('sales.show', compact('sale'));
    }

    public function updateStatus(SaleStatusRequest $request, Sale $sale)
    {
        $this->sales->changeStatus($sale, $request->status, $request->user(), $request->paid_at);
        $msg = $request->status === Sale::LUNAS ? 'Transaksi ditandai Lunas dan pemasukan tercatat di buku kas.' : 'Transaksi dibatalkan. Stok dikembalikan dan kas dikoreksi.';

        return $this->successResponse($request, route('sales.show', $sale), $msg);
    }
}
