@php($key = $user->exists ? 'user'.$user->id : 'user-new')
@php($self = $user->exists && $user->is(auth()->user()))
<div class="modal-header">
    <h5 class="modal-title">{{ $user->exists ? 'Ubah akun' : 'Tambah akun' }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
</div>
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="modal-form" novalidate autocomplete="off">
    @csrf
    @if ($user->exists) @method('PUT') @endif
    <div class="modal-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label required" for="name-{{ $key }}">Nama</label>
                <input id="name-{{ $key }}" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" autofocus>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="email-{{ $key }}">Email</label>
                <input id="email-{{ $key }}" type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="role_id-{{ $key }}">Peran</label>
                <select id="role_id-{{ $key }}" name="role_id" class="form-select @error('role_id') is-invalid @enderror" @disabled($self)>
                    <option value="">— Pilih peran —</option>
                    @foreach ($roles as $r)<option value="{{ $r->id }}" @selected(old('role_id', $user->role_id) == $r->id)>{{ $r->label }}</option>@endforeach
                </select>
                @if ($self)<input type="hidden" name="role_id" value="{{ $user->role_id }}"><div class="form-hint">Anda tidak dapat mengubah peran akun sendiri.</div>@endif
                @error('role_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6 d-flex align-items-end">
                @unless ($self)
                    <label class="form-check form-switch" for="is_active-{{ $key }}">
                        <input type="hidden" name="is_active" value="0">
                        <input id="is_active-{{ $key }}" class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                        <span class="form-check-label">Akun aktif</span>
                    </label>
                @endunless
            </div>
            <div class="col-md-6">
                <label class="form-label {{ $user->exists ? '' : 'required' }}" for="password-{{ $key }}">{{ $user->exists ? 'Atur ulang password' : 'Password' }}</label>
                <input id="password-{{ $key }}" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if ($user->exists)<div class="form-hint">Kosongkan bila tidak ingin mengubah password.</div>@endif
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password_confirmation-{{ $key }}">Konfirmasi password</label>
                <input id="password_confirmation-{{ $key }}" type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-link" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary ms-auto"><x-icon name="check" /> Simpan</button>
    </div>
</form>
