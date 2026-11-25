<div class="modal-header">
    <h5 class="modal-title">{{ $transaction->exists ? 'Ubah catatan kas' : 'Catatan kas manual' }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
</div>
<form method="POST" action="{{ $transaction->exists ? route('cash.update', $transaction) : route('cash.store') }}" class="modal-form" novalidate>
    @csrf
    @if ($transaction->exists) @method('PUT') @endif
    <div class="modal-body">
        @if (! \App\Models\Setting::current()->booksStarted())
            <x-books-alert />
        @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label required" for="cash_category_id">Kategori kas</label>
                <select id="cash_category_id" name="cash_category_id" class="form-select @error('cash_category_id') is-invalid @enderror" autofocus>
                    <option value="">— Pilih kategori —</option>
                    @foreach ($categories as $group => $items)
                        <optgroup label="{{ $group }}">
                            @foreach ($items as $c)<option value="{{ $c->id }}" @selected(old('cash_category_id', $transaction->cash_category_id) == $c->id)>{{ $c->name }} ({{ $c->type() === 'in' ? 'pemasukan' : 'pengeluaran' }})</option>@endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('cash_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-hint">Jenis pemasukan/pengeluaran mengikuti kelompok kategori.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="date">Tanggal</label>
                <input type="date" id="date" name="date" max="{{ today()->toDateString() }}" value="{{ old('date', optional($transaction->date)->toDateString()) }}" class="form-control @error('date') is-invalid @enderror">
                @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="amount">Nominal (Rp)</label>
                <input type="number" id="amount" name="amount" min="1" step="1" value="{{ old('amount', $transaction->amount ? (int) $transaction->amount : '') }}" class="form-control @error('amount') is-invalid @enderror">
                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="description">Keterangan</label>
                <input id="description" name="description" value="{{ old('description', $transaction->description) }}" class="form-control @error('description') is-invalid @enderror">
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="alert alert-secondary mt-3 mb-0 small">
            Catatan manual dipakai untuk <strong>pendapatan lain</strong> dan <strong>beban operasional</strong> (gaji, sewa, listrik, kemasan, transportasi). Pemasukan penjualan, restock, dan pembatalan dicatat otomatis oleh sistem.
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-link" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary ms-auto"><x-icon name="check" /> Simpan</button>
    </div>
</form>
