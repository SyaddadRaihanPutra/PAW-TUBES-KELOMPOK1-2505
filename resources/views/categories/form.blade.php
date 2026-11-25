<div class="modal-header">
    <h5 class="modal-title">{{ $category->exists ? 'Ubah kategori' : 'Tambah kategori' }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
</div>
<form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}" class="modal-form" novalidate>
    @csrf
    @if ($category->exists) @method('PUT') @endif
    <div class="modal-body">
        <label class="form-label required" for="name">Nama kategori</label>
        <input id="name" name="name" value="{{ old('name', $category->name) }}" class="form-control @error('name') is-invalid @enderror" autofocus>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-link" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary ms-auto"><x-icon name="check" /> Simpan</button>
    </div>
</form>
