@php($pfx = $idPrefix ?? 'modal-')
<div class="modal-header">
    <h5 class="modal-title">Ubah pengaturan toko</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
</div>
<form method="POST" action="{{ route('settings.update') }}" class="modal-form" novalidate>
    @csrf @method('PUT')
    <div class="modal-body">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label required" for="{{ $pfx }}store_name">Nama toko</label>
                <input id="{{ $pfx }}store_name" name="store_name" value="{{ old('store_name', $setting->store_name) }}" class="form-control @error('store_name') is-invalid @enderror" autofocus>
                @error('store_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="{{ $pfx }}address">Alamat</label>
                <textarea id="{{ $pfx }}address" name="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $setting->address) }}</textarea>
                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        @if (! $started || ! $locked)
            <hr>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="{{ $pfx }}books_start_date">Tanggal mulai pembukuan</label>
                    <input type="date" id="{{ $pfx }}books_start_date" name="books_start_date" max="{{ today()->toDateString() }}" value="{{ old('books_start_date', optional($setting->books_start_date)->toDateString()) }}" class="form-control @error('books_start_date') is-invalid @enderror">
                    @error('books_start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="{{ $pfx }}opening_cash">Kas awal (Rp)</label>
                    <input type="number" id="{{ $pfx }}opening_cash" name="opening_cash" min="0" step="1" value="{{ old('opening_cash', (int) $setting->opening_cash) }}" class="form-control @error('opening_cash') is-invalid @enderror">
                    @error('opening_cash')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        @else
            <div class="form-hint mt-3">Tanggal mulai dan kas awal terkunci. Buka kunci di halaman Pengaturan untuk mengubahnya.</div>
        @endif
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-link" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary ms-auto"><x-icon name="check" /> Simpan pengaturan</button>
    </div>
</form>
