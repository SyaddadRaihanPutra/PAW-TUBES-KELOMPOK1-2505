<div class="modal-header">
    <h5 class="modal-title">{{ $category->exists ? 'Ubah kategori kas' : 'Tambah kategori kas' }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
</div>
<form method="POST" action="{{ $category->exists ? route('cash-categories.update', $category) : route('cash-categories.store') }}" class="modal-form" novalidate>
    @csrf
    @if ($category->exists) @method('PUT') @endif
    <div class="modal-body">
        <div class="mb-3">
            <label class="form-label required" for="group">Kelompok</label>
            <select id="group" name="group" class="form-select @error('group') is-invalid @enderror" autofocus>
                <option value="">— Pilih kelompok —</option>
                @foreach (\App\Models\CashCategory::manualGroups() as $k => $g)<option value="{{ $k }}" @selected(old('group', $category->group) === $k)>{{ $g['label'] }} ({{ $g['type'] === 'in' ? 'pemasukan' : 'pengeluaran' }})</option>@endforeach
            </select>
            @error('group')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="form-label required" for="name">Nama kategori</label>
            <input id="name" name="name" value="{{ old('name', $category->name) }}" class="form-control @error('name') is-invalid @enderror">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-link" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary ms-auto"><x-icon name="check" /> Simpan</button>
    </div>
</form>
