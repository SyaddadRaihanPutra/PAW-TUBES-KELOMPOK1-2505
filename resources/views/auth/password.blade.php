@extends('layouts.app')
@section('title', 'Ubah password')
@section('pretitle', 'Akun saya')
@section('content')
<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Keamanan akun</h3>
            </div>
            <form method="POST" action="{{ route('password.update') }}" novalidate>
                @csrf @method('PUT')
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required" for="current_password">Password saat ini</label>
                        <input type="password" id="current_password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password" autofocus>
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label required" for="password">Password baru</label>
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label required" for="password_confirmation">Konfirmasi password baru</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" autocomplete="new-password">
                        @error('password_confirmation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-hint">Minimal 8 karakter dan berbeda dari password saat ini.</div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary"><x-icon name="check" /> Simpan password</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
