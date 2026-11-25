<!doctype html>
<html lang="id" data-bs-theme="light" data-bs-theme-primary="teal">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Masuk · StockLedger {{ $storeName }}</title>
    <link href="{{ asset('vendor/tabler/tabler.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/tabler/tabler-themes.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/tabler/tabler-vendors.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/toastr/toastr.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/toastr/toastr-teal.css') }}" rel="stylesheet">
    @include('partials.toastr')
</head>
<body class="d-flex flex-column">
<div class="page page-center">
    <div class="container container-tight py-4">
        <div class="text-center mb-4">
            <img src="{{ asset('assets/img/logo-batik-bimi.svg') }}" alt="Logo Batik bimi" class="navbar-brand-image" style="height: 4.5rem;">
            <div class="text-secondary">Sistem Inventaris dan Keuangan {{ $storeName }}</div>
        </div>
        <div class="card card-md">
            <div class="card-body">
                <h2 class="h2 text-center mb-4">Masuk ke akun Anda</h2>
                @if (session('success'))<script>toastr.success(@json(session('success')), 'Berhasil');</script>@endif
                <form action="{{ route('login.attempt') }}" method="POST" autocomplete="off" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="nama@batikbimi.test" autofocus>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-check"><input type="checkbox" name="remember" class="form-check-input"><span class="form-check-label">Ingat saya</span></label>
                    </div>
                    <div class="form-footer">
                        <button type="submit" class="btn btn-primary w-100">Masuk</button>
                    </div>
                </form>
            </div>
        </div>
        @if (app()->environment('local'))
            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title">Akun demo</h3></div>
                <div class="card-body small text-secondary">
                    Password: <code>password</code><br>
                    admin@batikbimi.test &middot; keuangan@batikbimi.test<br>gudang@batikbimi.test &middot; marketing@batikbimi.test
                </div>
            </div>
        @endif
    </div>
</div>
<script src="{{ asset('vendor/tabler/tabler.min.js') }}"></script>
<script src="{{ asset('vendor/tabler/tabler-theme.min.js') }}"></script>
</body>
</html>
