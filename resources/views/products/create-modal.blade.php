{{-- Modal tambah produk: disertakan langsung di halaman, tidak perlu membuka rute --}}
@php($booksStarted = \App\Models\Setting::current()->booksStarted())
@php($fromStock = request()->routeIs('stock.index'))
@php($newProduct = new \App\Models\Product(['min_stock' => 5]))
<div class="modal modal-blur fade" id="product-create-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            @include('products.form', [
                'product' => $newProduct,
                'categories' => \App\Models\Category::orderBy('name')->get(),
                'booksStarted' => $booksStarted,
                'canEditOpening' => $fromStock || ! $booksStarted,
                'stockMode' => $fromStock && $booksStarted ? 'restock' : 'opening',
                'source' => $fromStock ? 'stock' : 'products',
            ])
        </div>
    </div>
</div>
