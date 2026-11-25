{{-- Modal restock: disertakan langsung di halaman, tidak perlu membuka rute --}}
<div class="modal modal-blur fade" id="restock-modal-{{ $product->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            @include('stock.restock', ['product' => $product])
        </div>
    </div>
</div>
