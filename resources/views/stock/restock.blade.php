<div class="modal-header">
    <h5 class="modal-title">Restock &mdash; {{ $product->name }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
</div>
<form method="POST" action="{{ route('stock.restock.store', $product) }}" class="modal-form" novalidate
      data-restock-preview data-stock="{{ max(0, $product->stock) }}" data-cost="{{ (float) $product->cost_price }}">
    @csrf
    <div class="modal-body">
        <x-books-alert />
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label required" for="quantity-{{ $product->id }}">Jumlah restock</label>
                <input required id="quantity-{{ $product->id }}" name="quantity" type="number" min="1" value="{{ old('quantity') }}" class="form-control @error('quantity') is-invalid @enderror" data-restock-quantity autofocus>
                @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="unit_price-{{ $product->id }}">Harga beli per unit (Rp)</label>
                <input required id="unit_price-{{ $product->id }}" name="unit_price" type="number" min="1" step="1" value="{{ old('unit_price', (int) $product->cost_price ?: '') }}" class="form-control @error('unit_price') is-invalid @enderror" data-restock-price>
                @error('unit_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="date-{{ $product->id }}">Tanggal</label>
                <input required id="date-{{ $product->id }}" name="date" type="date" max="{{ today()->toDateString() }}" value="{{ old('date', today()->toDateString()) }}" class="form-control @error('date') is-invalid @enderror">
                @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="note-{{ $product->id }}">Catatan</label>
                <input id="note-{{ $product->id }}" name="note" value="{{ old('note') }}" class="form-control" placeholder="mis. dari pengrajin Pekalongan">
            </div>
        </div>
        <div class="alert alert-secondary mb-0 small" data-restock-output>Isi jumlah dan harga beli untuk melihat perhitungan.</div>
        <div class="small text-secondary mt-2">HPP rata-rata dihitung ulang otomatis; pembelian dicatat sebagai pengeluaran <em>Pembelian persediaan</em> di buku kas.</div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-link" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary ms-auto"><x-icon name="check" /> Simpan restock</button>
    </div>
</form>
