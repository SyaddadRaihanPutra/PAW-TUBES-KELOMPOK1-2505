@php
    $oldItems = old('items', [['product_id' => '', 'quantity' => 1]]);
    $productData = $products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'category' => $p->category->name, 'price' => (float) $p->sell_price, 'stock' => $p->stock])->values();
@endphp
<div class="modal-header">
    <h5 class="modal-title">Transaksi penjualan baru</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
</div>
<form method="POST" action="{{ route('sales.store') }}" id="sale-form" class="modal-form" novalidate>
    @csrf
    <div class="modal-body">
        @if (! $booksStarted)
            <x-books-alert />
        @endif
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Produk dijual</h3></div>
                    <div class="card-body border-bottom">
                        <input type="search" id="product-search" class="form-control" placeholder="Cari produk untuk ditambahkan (ketik nama)..." list="product-list" autocomplete="off">
                        <datalist id="product-list">
                            @foreach ($products as $p)<option value="{{ $p->name }}">{{ $p->category->name }} · stok {{ $p->stock }} · {{ rupiah($p->sell_price) }}</option>@endforeach
                        </datalist>
                        <div class="form-hint">Pilih dari daftar, atau tambahkan baris lalu pilih produk. Hanya produk yang masih ada stoknya yang tampil.</div>
                        @error('items')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter" id="items-table">
                            <thead><tr><th style="min-width: 220px">Produk</th><th class="text-end">Harga</th><th style="width: 110px">Jumlah</th><th class="text-end">Subtotal</th><th class="w-1"></th></tr></thead>
                            <tbody>
                            @foreach ($oldItems as $i => $item)
                                <tr class="item-row">
                                    <td>
                                        <select name="items[{{ $i }}][product_id]" class="form-select item-product @error("items.$i.product_id") is-invalid @enderror">
                                            <option value="">— Pilih produk —</option>
                                            @foreach ($products as $p)<option value="{{ $p->id }}" @selected(($item['product_id'] ?? '') == $p->id)>{{ $p->name }} (stok {{ $p->stock }})</option>@endforeach
                                        </select>
                                        @error("items.$i.product_id")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </td>
                                    <td class="money item-price">-</td>
                                    <td>
                                        <input type="number" min="1" name="items[{{ $i }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" class="form-control item-qty @error("items.$i.quantity") is-invalid @enderror">
                                        @error("items.$i.quantity")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </td>
                                    <td class="money item-subtotal">-</td>
                                    <td><button type="button" class="btn btn-icon btn-ghost-danger remove-row" title="Hapus baris"><x-icon name="x" /></button></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer"><button type="button" class="btn" id="add-row"><x-icon name="plus" /> Tambah baris</button></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Ringkasan pembayaran</h3></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label required" for="sale_date">Tanggal transaksi</label>
                            <input type="date" id="sale_date" name="sale_date" max="{{ today()->toDateString() }}" value="{{ old('sale_date', today()->toDateString()) }}" class="form-control @error('sale_date') is-invalid @enderror">
                            @error('sale_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Status pembayaran</label>
                            <div class="form-selectgroup w-100">
                                <label class="form-selectgroup-item flex-fill"><input type="radio" name="status" value="lunas" class="form-selectgroup-input" @checked(old('status', 'lunas') === 'lunas')><span class="form-selectgroup-label">Lunas</span></label>
                                <label class="form-selectgroup-item flex-fill"><input type="radio" name="status" value="belum_lunas" class="form-selectgroup-input" @checked(old('status') === 'belum_lunas')><span class="form-selectgroup-label">Belum Lunas</span></label>
                            </div>
                            @error('status')<div class="text-danger small">{{ $message }}</div>@enderror
                            <div class="form-hint">Lunas otomatis tercatat sebagai pemasukan di buku kas.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="note">Catatan</label>
                            <textarea id="note" name="note" rows="2" class="form-control @error('note') is-invalid @enderror">{{ old('note') }}</textarea>
                        </div>
                        <div class="d-flex justify-content-between align-items-center border-top pt-3">
                            <span class="text-secondary">Total pembayaran</span>
                            <span class="h2 mb-0" id="grand-total">Rp 0</span>
                        </div>
                        <div class="small text-secondary">Harga dan total final dihitung ulang oleh server dari harga jual produk.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-link" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary ms-auto" @disabled(! $booksStarted)><x-icon name="check" /> Simpan transaksi</button>
    </div>
</form>
<script>
(function () {
    const products = @json($productData);
    const byId = Object.fromEntries(products.map(p => [p.id, p]));
    const tbody = document.querySelector('#items-table tbody');
    const rp = v => 'Rp ' + Math.round(v).toLocaleString('id-ID');
    const template = tbody.querySelector('.item-row').cloneNode(true);

    function reindex() {
        tbody.querySelectorAll('.item-row').forEach((row, i) => {
            row.querySelector('.item-product').name = `items[${i}][product_id]`;
            row.querySelector('.item-qty').name = `items[${i}][quantity]`;
        });
    }
    function recalc() {
        let total = 0;
        tbody.querySelectorAll('.item-row').forEach(row => {
            const p = byId[row.querySelector('.item-product').value];
            const qtyInput = row.querySelector('.item-qty');
            const qty = parseInt(qtyInput.value) || 0;
            if (p) {
                qtyInput.max = p.stock;
                const sub = p.price * qty;
                total += sub;
                row.querySelector('.item-price').textContent = rp(p.price);
                row.querySelector('.item-subtotal').textContent = rp(sub);
                row.querySelector('.item-subtotal').classList.toggle('text-danger', qty > p.stock);
            } else {
                row.querySelector('.item-price').textContent = '-';
                row.querySelector('.item-subtotal').textContent = '-';
            }
        });
        document.getElementById('grand-total').textContent = rp(total);
    }
    function addRow(productId) {
        const row = template.cloneNode(true);
        row.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        row.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
        row.querySelector('.item-product').value = productId || '';
        row.querySelector('.item-qty').value = 1;
        tbody.appendChild(row);
        reindex(); recalc();
        return row;
    }
    document.getElementById('add-row').addEventListener('click', () => addRow());
    tbody.addEventListener('click', e => {
        if (e.target.closest('.remove-row')) {
            if (tbody.querySelectorAll('.item-row').length > 1) e.target.closest('.item-row').remove();
            else { tbody.querySelector('.item-product').value = ''; }
            reindex(); recalc();
        }
    });
    tbody.addEventListener('input', recalc);
    tbody.addEventListener('change', recalc);
    document.getElementById('product-search').addEventListener('change', function () {
        const p = products.find(x => x.name === this.value);
        if (!p) return;
        const existing = [...tbody.querySelectorAll('.item-product')].find(s => s.value == p.id);
        if (existing) { const q = existing.closest('tr').querySelector('.item-qty'); q.value = (parseInt(q.value) || 0) + 1; }
        else {
            const empty = [...tbody.querySelectorAll('.item-product')].find(s => !s.value);
            if (empty) empty.value = p.id; else addRow(p.id);
        }
        this.value = ''; recalc();
    });
    recalc();
})();
</script>
