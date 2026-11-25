<div class="modal-header">
    <h5 class="modal-title">Kurangi stok &mdash; {{ $product->name }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
</div>
<form method="POST" action="{{ route('stock.adjust.store', $product) }}" class="modal-form" novalidate data-confirm="Kurangi stok {{ $product->name }}? Nilainya akan dicatat sebagai kerugian persediaan.">
    @csrf
    <div class="modal-body">
        <x-books-alert />
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label required" for="quantity">Jumlah pengurangan</label>
                <input id="quantity" name="quantity" type="number" min="1" max="{{ $product->stock }}" value="{{ old('quantity') }}" class="form-control @error('quantity') is-invalid @enderror" autofocus>
                @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="date">Tanggal</label>
                <input id="date" name="date" type="date" max="{{ today()->toDateString() }}" value="{{ old('date', today()->toDateString()) }}" class="form-control @error('date') is-invalid @enderror">
                @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="reason_type">Alasan</label>
                <select id="reason_type" name="reason_type" class="form-select @error('reason_type') is-invalid @enderror">
                    <option value="">— Pilih alasan —</option>
                    @foreach (['Rusak', 'Hilang', 'Koreksi'] as $r)<option @selected(old('reason_type') === $r)>{{ $r }}</option>@endforeach
                </select>
                @error('reason_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="reason">Keterangan</label>
                <input id="reason" name="reason" value="{{ old('reason') }}" class="form-control @error('reason') is-invalid @enderror" placeholder="mis. kain sobek saat display">
                @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="small text-secondary mt-3">Stok saat ini: <strong>{{ $product->stock }}</strong> &middot; HPP rata-rata: <strong>{{ rupiah($product->cost_price) }}</strong>. Penyesuaian masuk sebagai <em>Kerugian persediaan</em> pada laporan laba bersih.</div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-link" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-warning ms-auto"><x-icon name="check" /> Simpan penyesuaian</button>
    </div>
</form>
