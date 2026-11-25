<!doctype html>
<html lang="id" data-bs-theme="light" data-bs-theme-primary="teal">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('heading') · StockLedger</title>
    <link href="{{ asset('vendor/tabler/tabler.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/tabler/tabler-themes.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/tabler/tabler-vendors.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/toastr/toastr.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/toastr/toastr-teal.css') }}" rel="stylesheet">
</head>
<body class="border-top-wide border-primary d-flex flex-column">
<div class="page page-center">
    <div class="container-tight py-4">
        <div class="empty">
            <div class="empty-header">@yield('code')</div>
            <p class="empty-title">@yield('heading')</p>
            <p class="empty-subtitle text-secondary">@yield('message')</p>
            <div class="empty-action">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn">Kembali</a>
                <a href="{{ url('/dashboard') }}" class="btn btn-primary">Ke Dashboard</a>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('vendor/tabler/tabler.min.js') }}"></script>
<script src="{{ asset('vendor/tabler/tabler-theme.min.js') }}"></script>
</body>
</html>
