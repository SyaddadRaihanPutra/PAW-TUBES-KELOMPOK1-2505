@php
    $is = fn (...$p) => request()->routeIs(...$p);
    $link = fn ($route, $pattern) => ($is($pattern) ? ' active' : '');
@endphp
<aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <h1 class="navbar-brand navbar-brand-autodark">
            <a href="{{ route('dashboard') }}" class="navbar-brand-text text-decoration-none">
                StockLedger<small>{{ $storeName }}</small>
            </a>
        </h1>
        <div class="navbar-nav flex-row d-lg-none">
            @include('partials.user-menu')
        </div>
        <div class="collapse navbar-collapse" id="sidebar-menu">
            <ul class="navbar-nav pt-lg-3">
                <li class="nav-item{{ $link('dashboard', 'dashboard') }}">
                    <a class="nav-link" href="{{ route('dashboard') }}">
                        <span class="nav-link-icon"><x-icon name="home" /></span><span class="nav-link-title">Dashboard</span>
                    </a>
                </li>

                <li class="nav-section">Persediaan</li>
                @can('view-products')
                    <li class="nav-item{{ $link('', 'products.*') }}">
                        <a class="nav-link" href="{{ route('products.index') }}"><span class="nav-link-icon"><x-icon name="package" /></span><span class="nav-link-title">Produk</span></a>
                    </li>
                    <li class="nav-item{{ $link('', 'categories.*') }}">
                        <a class="nav-link" href="{{ route('categories.index') }}"><span class="nav-link-icon"><x-icon name="category" /></span><span class="nav-link-title">Kategori Produk</span></a>
                    </li>
                @endcan
                @can('view-stock')
                    <li class="nav-item{{ $is('stock.index', 'stock.restock', 'stock.adjust') ? ' active' : '' }}">
                        <a class="nav-link" href="{{ route('stock.index') }}"><span class="nav-link-icon"><x-icon name="box" /></span><span class="nav-link-title">Stok Barang</span></a>
                    </li>
                    <li class="nav-item{{ $link('', 'stock.history') }}">
                        <a class="nav-link" href="{{ route('stock.history') }}"><span class="nav-link-icon"><x-icon name="history" /></span><span class="nav-link-title">Riwayat Stok</span></a>
                    </li>
                @endcan

                @canany(['view-sales', 'view-cash'])
                    <li class="nav-section">Transaksi &amp; Kas</li>
                @endcanany
                @can('manage-sales')
                    <li class="nav-item{{ $link('', 'sales.create') }}">
                        <a class="nav-link" href="{{ route('sales.create') }}"><span class="nav-link-icon"><x-icon name="shopping-cart" /></span><span class="nav-link-title">Transaksi Baru</span></a>
                    </li>
                @endcan
                @can('view-sales')
                    <li class="nav-item{{ $is('sales.index', 'sales.show') ? ' active' : '' }}">
                        <a class="nav-link" href="{{ route('sales.index') }}"><span class="nav-link-icon"><x-icon name="receipt" /></span><span class="nav-link-title">Riwayat Penjualan</span></a>
                    </li>
                @endcan
                @can('view-cash')
                    <li class="nav-item{{ $is('cash.*') ? ' active' : '' }}">
                        <a class="nav-link" href="{{ route('cash.index') }}"><span class="nav-link-icon"><x-icon name="wallet" /></span><span class="nav-link-title">Buku Kas</span></a>
                    </li>
                @endcan
                @can('manage-cash')
                    <li class="nav-item{{ $link('', 'cash-categories.*') }}">
                        <a class="nav-link" href="{{ route('cash-categories.index') }}"><span class="nav-link-icon"><x-icon name="list" /></span><span class="nav-link-title">Kategori Kas</span></a>
                    </li>
                @endcan

                @canany(['view-analytics', 'report-stock', 'report-sales', 'report-financial'])
                    <li class="nav-section">Analitik &amp; Laporan</li>
                @endcanany
                @can('view-analytics')
                    <li class="nav-item{{ $link('', 'analytics.*') }}">
                        <a class="nav-link" href="{{ route('analytics.index') }}"><span class="nav-link-icon"><x-icon name="chart-line" /></span><span class="nav-link-title">Analitik Penjualan</span></a>
                    </li>
                @endcan
                @can('report-stock')
                    <li class="nav-item{{ $link('', 'reports.stock*') }}">
                        <a class="nav-link" href="{{ route('reports.stock') }}"><span class="nav-link-icon"><x-icon name="report" /></span><span class="nav-link-title">Laporan Stok</span></a>
                    </li>
                @endcan
                @can('report-sales')
                    <li class="nav-item{{ $link('', 'reports.sales*') }}">
                        <a class="nav-link" href="{{ route('reports.sales') }}"><span class="nav-link-icon"><x-icon name="file-invoice" /></span><span class="nav-link-title">Laporan Penjualan</span></a>
                    </li>
                @endcan
                @can('report-financial')
                    <li class="nav-item{{ $link('', 'reports.financial*') }}">
                        <a class="nav-link" href="{{ route('reports.financial') }}"><span class="nav-link-icon"><x-icon name="report-money" /></span><span class="nav-link-title">Laporan Keuangan</span></a>
                    </li>
                @endcan

                @canany(['manage-users', 'manage-settings'])
                    <li class="nav-section">Administrasi</li>
                    <li class="nav-item{{ $link('', 'users.*') }}">
                        <a class="nav-link" href="{{ route('users.index') }}"><span class="nav-link-icon"><x-icon name="users" /></span><span class="nav-link-title">Akun Pengguna</span></a>
                    </li>
                    <li class="nav-item{{ $link('', 'settings.*') }}">
                        <a class="nav-link" href="{{ route('settings.edit') }}"><span class="nav-link-icon"><x-icon name="settings" /></span><span class="nav-link-title">Pengaturan Toko</span></a>
                    </li>
                @endcanany
            </ul>
        </div>
    </div>
</aside>
