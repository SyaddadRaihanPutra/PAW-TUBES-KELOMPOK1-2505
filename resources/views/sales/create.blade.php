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
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter" id="items-table">
                            <thead><tr><th style="min-width: 220px">Produk</th><th class="text-end">Harga</th><th style="width: 110px">Jumlah</th><th class="text-end">Subtotal</th><th class="w-1"></th></tr></thead>
                            <tbody>
                            @foreach ($oldItems as $i => $item)
                                <tr class="item-row">
                                    <td>
                                        <select name="items[{{ $i }}][product_id]" class="form-select item-product @error("items.$i.product_id") is-invalid @enderror" data-placeholder="— Pilih produk —">
                                            <option value=""></option>
                                            @foreach ($products as $p)<option value="{{ $p->id }}" @selected(($item['product_id'] ?? '') == $p->id)>{{ $p->name }} (stok {{ $p->stock }})</option>@endforeach
                                        </select>
                                        @error("items.$i.product_id")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </td>
                                    <td class="money item-price">-</td>
                                    <td>
                                        <input type="number" min="1" name="items[{{ $i }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" class="form-control item-qty @error("items.$i.quantity") is-invalid @enderror">
                                        @error("items.$i.quantity")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="stock-warn text-danger d-none"></div>
                                    </td>
                                    <td class="money item-subtotal">-</td>
                                    <td><button type="button" class="btn btn-icon btn-ghost-danger remove-row" title="Hapus baris"><x-icon name="x" /></button></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer">
                        <button type="button" class="btn" id="add-row"><x-icon name="plus" /> Tambah baris</button>
                        @error('items')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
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
        <div class="kbd-hint ms-auto d-none d-md-block"><span id="item-count">0</span> produk dipilih &middot; <kbd>Enter</kbd> di kolom jumlah menambah baris &middot; <kbd>Ctrl</kbd>+<kbd>Enter</kbd> menyimpan</div>
        <button type="submit" class="btn btn-primary ms-md-0 ms-auto" @disabled(! $booksStarted)><x-icon name="check" /> Simpan transaksi</button>
    </div>
</form>
<script>
(function () {
    const $ = window.jQuery;
    const products = @json($productData);
    const byId = Object.fromEntries(products.map(p => [String(p.id), p]));
    const tbody = document.querySelector('#items-table tbody');
    const $tbody = $(tbody);
    const $modal = $('#form-modal');
    // Fragmen ini bisa tampil di modal (AJAX) atau halaman biasa (tanpa JavaScript modal).
    const dropdownParent = $modal.length && $modal.has(tbody).length ? $modal : $(document.body);
    const rp = v => 'Rp ' + Math.round(v).toLocaleString('id-ID');

    // Simpan salinan baris kosong SEBELUM Select2 dipasang.
    const template = tbody.querySelector('.item-row').cloneNode(true);
    template.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    template.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
    template.querySelector('.item-product').value = '';

    /* ---------------- Select2 ---------------- */
    function formatProduct(opt) {
        if (!opt.id) return opt.text;
        const p = byId[String(opt.id)];
        if (!p) return opt.text;
        return $('<div class="select2-product-option"></div>')
            .append($('<span></span>').text(p.name).append($('<br>')).append($('<small></small>').text(p.category)))
            .append($('<small class="text-end"></small>').text('stok ' + p.stock).append($('<br>')).append(document.createTextNode(rp(p.price))));
    }
    function formatSelection(opt) {
        const p = byId[String(opt.id)];
        return p ? p.name + ' (stok ' + p.stock + ')' : opt.text;
    }
    // Cari berdasarkan nama atau kategori produk.
    function matcher(params, data) {
        const term = (params.term || '').trim().toLowerCase();
        if (!term) return data;
        const p = byId[String(data.id)];
        const haystack = ((p ? p.name + ' ' + p.category : data.text) || '').toLowerCase();
        return term.split(/\s+/).every(t => haystack.includes(t)) ? data : null;
    }
    function initSelect2(select, extra) {
        $(select).select2(Object.assign({
            theme: 'bootstrap-5',
            language: 'id',
            width: '100%',
            dropdownParent: dropdownParent,
            placeholder: select.dataset.placeholder || '— Pilih produk —',
            allowClear: true,
            templateResult: formatProduct,
            templateSelection: formatSelection,
            matcher: matcher,
        }, extra || {}));
    }

    /* ------------- Hitung & susun baris ------------- */
    function rowSelects() { return [...tbody.querySelectorAll('select.item-product')]; }

    function reindex() {
        tbody.querySelectorAll('.item-row').forEach((row, i) => {
            row.querySelector('.item-product').name = `items[${i}][product_id]`;
            row.querySelector('.item-qty').name = `items[${i}][quantity]`;
        });
    }
    // Produk yang sudah dipilih di baris lain tidak bisa dipilih lagi.
    function syncDisabled() {
        const chosen = rowSelects().map(s => s.value).filter(Boolean);
        rowSelects().forEach(sel => {
            [...sel.options].forEach(o => { if (o.value) o.disabled = o.value !== sel.value && chosen.includes(o.value); });
        });
    }
    function recalc() {
        let total = 0, count = 0;
        tbody.querySelectorAll('.item-row').forEach(row => {
            const p = byId[row.querySelector('.item-product').value];
            const qtyInput = row.querySelector('.item-qty');
            const qty = parseInt(qtyInput.value) || 0;
            const warn = row.querySelector('.stock-warn');
            if (p) {
                count++;
                qtyInput.max = p.stock;
                const sub = p.price * qty;
                total += sub;
                row.querySelector('.item-price').textContent = rp(p.price);
                row.querySelector('.item-subtotal').textContent = rp(sub);
                row.querySelector('.item-subtotal').classList.toggle('text-danger', qty > p.stock);
                if (warn) {
                    // Peringatan langsung bila jumlah melebihi stok yang tersedia.
                    warn.textContent = qty > p.stock ? 'Melebihi stok (tersedia ' + p.stock + ')' : '';
                    warn.classList.toggle('d-none', !(qty > p.stock));
                }
            } else {
                row.querySelector('.item-price').textContent = '-';
                row.querySelector('.item-subtotal').textContent = '-';
                if (warn) { warn.textContent = ''; warn.classList.add('d-none'); }
            }
        });
        document.getElementById('grand-total').textContent = rp(total);
        const countEl = document.getElementById('item-count');
        if (countEl) countEl.textContent = count;
    }
    function refresh() { syncDisabled(); recalc(); }

    function addRow(productId) {
        const row = template.cloneNode(true);
        row.querySelector('.item-qty').value = 1;
        tbody.appendChild(row);
        const sel = row.querySelector('.item-product');
        sel.value = productId ? String(productId) : '';
        initSelect2(sel);
        reindex(); refresh();
        if (!productId) $(sel).select2('open');
        return row;
    }

    rowSelects().forEach(sel => initSelect2(sel));

    document.getElementById('add-row').addEventListener('click', () => addRow());
    tbody.addEventListener('click', e => {
        if (!e.target.closest('.remove-row')) return;
        const row = e.target.closest('.item-row');
        if (tbody.querySelectorAll('.item-row').length > 1) {
            $(row.querySelector('.item-product')).select2('destroy');
            row.remove();
        } else {
            $(row.querySelector('.item-product')).val(null).trigger('change');
            row.querySelector('.item-qty').value = 1;
        }
        reindex(); refresh();
    });
    tbody.addEventListener('input', recalc);
    // Enter di kolom jumlah menambah baris (bukan menyimpan transaksi); Ctrl+Enter menyimpan.
    document.getElementById('sale-form').addEventListener('keydown', e => {
        if (e.key !== 'Enter' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'BUTTON') return;
        if (e.ctrlKey || e.metaKey) {
            e.preventDefault();
            const form = document.getElementById('sale-form');
            form.requestSubmit ? form.requestSubmit() : form.submit();
            return;
        }
        if (e.target.matches('.item-qty')) {
            e.preventDefault();
            const rows = tbody.querySelectorAll('.item-row');
            const last = rows[rows.length - 1];
            const sel = last.querySelector('.item-product');
            // Bila baris terakhir sudah berisi produk, tambah baris baru; bila belum, fokus ke pemilihan produk.
            if (sel.value) addRow(); else $(sel).select2('open');
        } else if (e.target.matches('input:not([type="submit"]):not([type="radio"])')) {
            e.preventDefault(); // cegah penyimpanan tak sengaja dari kolom tanggal
        }
    });
    // Select2 memicu event "change" lewat jQuery, jadi didengarkan dengan jQuery.
    $tbody.on('change', '.item-product', function () {
        this.classList.remove('is-invalid');
        refresh();
        if (this.value) {
            const qty = this.closest('tr').querySelector('.item-qty');
            qty.focus(); qty.select();
        }
    });

    // Bersihkan Select2 saat modal ditutup agar dropdown tidak tertinggal.
    $modal.one('hide.bs.modal', function () {
        $(tbody).find('select.item-product').each(function () {
            if ($(this).data('select2')) $(this).select2('destroy');
        });
    });

    refresh();
})();
</script>
