<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Services\StockService;
use Illuminate\Http\Request;

class ProductController extends Controller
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
        $products = apply_sort($query, ['name' => 'name', 'sell_price' => 'sell_price', 'stock' => 'stock', 'created_at' => 'created_at'], '-created_at')
            ->orderBy('id', 'desc')
            ->paginate(15)->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        $booksStarted = Setting::current()->booksStarted();

        return $this->formResponse('products.form', [
            'product' => new Product(['min_stock' => 5]),
            'categories' => Category::orderBy('name')->get(),
            'booksStarted' => $booksStarted,
            'canEditOpening' => ! $booksStarted,
            'source' => 'products',
        ], 'Tambah produk', 'Produk');
    }

    public function store(ProductRequest $request)
    {
        $fromStock = $request->input('source') === 'stock';
        $data = $this->validatedProductData($request);

        if ($fromStock) {
            $this->stock->createProductFromStock($data, $request->user());
        } else {
            $this->stock->createProduct($data, $request->user());
        }

        $route = $fromStock ? 'stock.index' : 'products.index';

        return $this->successResponse($request, route($route), 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        $booksStarted = Setting::current()->booksStarted();

        return $this->formResponse('products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'booksStarted' => $booksStarted,
            'canEditOpening' => ! $booksStarted && ! $product->stockHistories()->where('type', '!=', 'opening')->exists(),
        ], 'Ubah produk', 'Produk');
    }

    public function update(ProductRequest $request, Product $product)
    {
        $this->stock->updateProduct($product, $this->validatedProductData($request), $request->user());

        return $this->successResponse($request, route('products.index'), 'Produk berhasil diubah.');
    }

    /** Simpan berkas foto ke disk publik dan siapkan data produk untuk service. */
    private function validatedProductData(ProductRequest $request): array
    {
        $data = $request->validated();

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('products', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $data['photo'] = null;
        } else {
            unset($data['photo']);
        }

        unset($data['remove_photo'], $data['source']);

        return $data;
    }

    public function destroy(Product $product)
    {
        $this->stock->deleteProduct($product);

        return redirect()->route('products.index')->with('success', "Produk \"{$product->name}\" berhasil dihapus.");
    }
}
