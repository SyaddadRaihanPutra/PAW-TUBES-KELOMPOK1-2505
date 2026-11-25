@php($key = $product->exists ? 'product'.$product->id : 'product-new')
@php($stockMode = $stockMode ?? 'opening')
<div class="modal-header">
    <h5 class="modal-title">{{ $product->exists ? 'Ubah produk' : 'Tambah produk' }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
</div>
<form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="modal-form" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($product->exists) @method('PUT') @else <input type="hidden" name="source" value="{{ $source ?? 'products' }}"> @endif
    <div class="modal-body">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label required" for="name-{{ $key }}">Nama produk</label>
                <input id="name-{{ $key }}" name="name" value="{{ old('name', $product->name) }}" class="form-control @error('name') is-invalid @enderror" autofocus>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label required" for="category_id-{{ $key }}">Kategori</label>
                <select id="category_id-{{ $key }}" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                    <option value="">— Pilih kategori —</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
                </select>
                @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="description-{{ $key }}">Deskripsi</label>
                <textarea id="description-{{ $key }}" name="description" rows="2" class="form-control @error('description') is-invalid @enderror">{{ old('description', $product->description) }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                @php($photoUrl = $product->photoUrl())
                <label class="form-label" for="photo-{{ $key }}">Foto produk</label>
                <div class="row g-3 align-items-start">
                    <div class="col-auto">
                        <div class="photo-preview border rounded d-flex align-items-center justify-content-center overflow-hidden"
                             data-photo-preview
                             style="width: 96px; height: 96px;">
                            @if ($photoUrl)
                                <img src="{{ $photoUrl }}" alt="Pratinjau foto produk" class="w-100 h-100" style="object-fit: cover;">
                            @else
                                <x-icon name="package" size="32" class="text-secondary" />
                            @endif
                        </div>
                    </div>
                    <div class="col">
                        <input id="photo-{{ $key }}" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="form-control @error('photo') is-invalid @enderror" data-photo-input>
                        <div class="form-hint mt-1" data-photo-filename>Belum ada foto dipilih. JPG, PNG, atau WebP, maksimal 2 MB.</div>
                        @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($photoUrl)
                            <label class="form-check mt-2">
                                <input type="checkbox" name="remove_photo" value="1" class="form-check-input @error('remove_photo') is-invalid @enderror" data-photo-remove>
                                <span class="form-check-label">Hapus foto yang tersimpan</span>
                            </label>
                            @error('remove_photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label required" for="sell_price-{{ $key }}">Harga jual (Rp)</label>
                <input id="sell_price-{{ $key }}" name="sell_price" type="number" min="1" step="1" value="{{ old('sell_price', $product->sell_price ? (int) $product->sell_price : '') }}" class="form-control @error('sell_price') is-invalid @enderror">
                @error('sell_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label required" for="min_stock-{{ $key }}">Stok minimum</label>
                <input id="min_stock-{{ $key }}" name="min_stock" type="number" min="0" value="{{ old('min_stock', $product->min_stock) }}" class="form-control @error('min_stock') is-invalid @enderror">
                @error('min_stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-hint">Peringatan muncul saat stok mencapai atau di bawah angka ini.</div>
            </div>
        </div>

        <hr>
        @if ($canEditOpening)
            <h4>{{ $stockMode === 'restock' ? 'Stok awal (restock)' : 'Stok awal' }}</h4>
            <p class="text-secondary small">
                @if ($stockMode === 'restock')
                    Pembukuan sudah dimulai. Stok dan harga beli yang diisi akan langsung dicatat sebagai restock, termasuk mutasi stok dan pengeluaran kas.
                @else
                    Pembukuan belum dimulai, sehingga produk boleh diisi stok awal dan harga beli awal. Setelah pembukuan dimulai, stok hanya bertambah melalui restock.
                @endif
            </p>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="stock-{{ $key }}">Stok awal</label>
                    <input id="stock-{{ $key }}" name="stock" type="number" min="0" value="{{ old('stock', $product->stock ?? 0) }}" class="form-control @error('stock') is-invalid @enderror">
                    @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="cost_price-{{ $key }}">Harga beli awal per unit (Rp)</label>
                    <input id="cost_price-{{ $key }}" name="cost_price" type="number" min="0" step="1" value="{{ old('cost_price', (int) $product->cost_price) }}" class="form-control @error('cost_price') is-invalid @enderror">
                    @error('cost_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        @else
            <div class="row g-3">
                <div class="col-md-4"><div class="text-secondary small">Stok saat ini</div><div class="h3">{{ $product->stock ?? 0 }}</div></div>
                <div class="col-md-4"><div class="text-secondary small">HPP rata-rata</div><div class="h3">{{ rupiah($product->cost_price) }}</div></div>
                <div class="col-12"><div class="form-hint">Stok dan HPP rata-rata tidak diedit manual. {{ $booksStarted ? 'Tambah stok melalui menu Stok Barang → Restock.' : '' }}</div></div>
            </div>
        @endif
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-link" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary ms-auto"><x-icon name="check" /> Simpan</button>
    </div>
</form>
